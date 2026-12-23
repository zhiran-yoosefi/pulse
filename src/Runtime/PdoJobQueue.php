<?php

declare(strict_types=1);

namespace Pulse\Runtime;

use DomainException;
use PDO;
use Pulse\Domain\JobMessage;
use Pulse\Domain\JobState;
use Pulse\Domain\ReservedJob;
use RuntimeException;

final readonly class PdoJobQueue
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'pgsql') {
            throw new \InvalidArgumentException('PULSE requires the PDO PostgreSQL driver.');
        }

        $this->pdo = $pdo;
    }

    /** Returns false when the same idempotency key and payload were already enqueued. */
    public function enqueue(JobMessage $message): bool
    {
        $insert = $this->pdo->prepare(<<<'SQL'
            INSERT INTO jobs (
                id, queue_name, job_type, payload, state, attempts,
                max_attempts, idempotency_key
            ) VALUES (
                :id, :queue_name, :job_type, CAST(:payload AS jsonb), 'pending', 0,
                :max_attempts, :idempotency_key
            )
            ON CONFLICT (queue_name, idempotency_key) DO NOTHING
            RETURNING id
            SQL);
        $insert->execute([
            'id' => $message->id,
            'queue_name' => $message->queue,
            'job_type' => $message->type,
            'payload' => $message->payloadJson(),
            'max_attempts' => $message->maxAttempts,
            'idempotency_key' => $message->idempotencyKey,
        ]);

        if ($insert->fetchColumn() !== false) {
            return true;
        }

        $existing = $this->pdo->prepare(<<<'SQL'
            SELECT job_type, payload, max_attempts
            FROM jobs
            WHERE queue_name = :queue_name AND idempotency_key = :idempotency_key
            SQL);
        $existing->execute([
            'queue_name' => $message->queue,
            'idempotency_key' => $message->idempotencyKey,
        ]);
        $row = $existing->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            throw new RuntimeException('Conflicting job disappeared before it could be read.');
        }

        $storedPayload = json_decode((string) $row['payload'], true, 512, JSON_THROW_ON_ERROR);
        if (is_array($storedPayload) === false) {
            throw new RuntimeException('Stored job payload must be a JSON object or array.');
        }
        if ($row['job_type'] !== $message->type
            || $this->canonicalize($storedPayload) !== $this->canonicalize($message->payload)
            || (int) $row['max_attempts'] !== $message->maxAttempts) {
            throw new DomainException('Idempotency key was already used for a different job message.');
        }

        return false;
    }

    /**
     * @param  array<mixed, mixed>  $value
     * @return array<mixed, mixed>
     */
    private function canonicalize(array $value): array
    {
        if (array_is_list($value)) {
            return array_map(
                fn (mixed $item): mixed => is_array($item) ? $this->canonicalize($item) : $item,
                $value,
            );
        }

        ksort($value);
        foreach ($value as $key => $item) {
            if (is_array($item)) {
                $value[$key] = $this->canonicalize($item);
            }
        }

        return $value;
    }

    public function reserve(string $queue, string $workerId, int $leaseSeconds = 30): ?ReservedJob
    {
        if (trim($queue) === '' || trim($workerId) === '' || $leaseSeconds < 1 || $leaseSeconds > 3600) {
            throw new \InvalidArgumentException('Invalid queue reservation parameters.');
        }
        if ($this->pdo->inTransaction()) {
            throw new RuntimeException('Job reservation must own its short database transaction.');
        }

        $this->pdo->beginTransaction();
        $transactionOpen = true;
        try {
            $statement = $this->pdo->prepare(<<<'SQL'
                WITH candidate AS (
                    SELECT id
                    FROM jobs
                    WHERE queue_name = :queue_name
                      AND attempts < max_attempts
                      AND (
                          (state IN ('pending', 'retry_wait') AND available_at <= clock_timestamp())
                          OR
                          (state = 'reserved' AND lease_expires_at < clock_timestamp())
                      )
                    ORDER BY available_at ASC, created_at ASC
                    LIMIT 1
                    FOR UPDATE SKIP LOCKED
                )
                UPDATE jobs AS job
                SET state = 'reserved',
                    attempts = job.attempts + 1,
                    locked_by = :worker_id,
                    lease_expires_at = clock_timestamp() + make_interval(secs => :lease_seconds),
                    updated_at = clock_timestamp()
                FROM candidate
                WHERE job.id = candidate.id
                RETURNING job.id, job.queue_name, job.job_type, job.payload,
                          job.idempotency_key, job.max_attempts, job.attempts
                SQL);
            $statement->execute([
                'queue_name' => $queue,
                'worker_id' => $workerId,
                'lease_seconds' => $leaseSeconds,
            ]);
            $row = $statement->fetch(PDO::FETCH_ASSOC);
            $this->pdo->commit();
            $transactionOpen = false;

            if ($row === false) {
                return null;
            }

            $decodedPayload = json_decode((string) $row['payload'], true, 512, JSON_THROW_ON_ERROR);
            if (is_array($decodedPayload) === false) {
                throw new RuntimeException('Stored job payload must be a JSON object or array.');
            }
            /** @var array<string, mixed> $payload */
            $payload = $decodedPayload;

            return new ReservedJob(
                new JobMessage(
                    (string) $row['id'],
                    (string) $row['queue_name'],
                    (string) $row['job_type'],
                    $payload,
                    (string) $row['idempotency_key'],
                    (int) $row['max_attempts'],
                ),
                (int) $row['attempts'],
            );
        } catch (\Throwable $exception) {
            if ($transactionOpen) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    public function acknowledge(string $jobId, string $workerId): bool
    {
        $statement = $this->pdo->prepare(<<<'SQL'
            UPDATE jobs
            SET state = 'succeeded',
                locked_by = NULL,
                lease_expires_at = NULL,
                completed_at = clock_timestamp(),
                updated_at = clock_timestamp()
            WHERE id = :id
              AND state = 'reserved'
              AND locked_by = :worker_id
              AND lease_expires_at > clock_timestamp()
            RETURNING id
            SQL);
        $statement->execute(['id' => $jobId, 'worker_id' => $workerId]);

        return $statement->fetchColumn() !== false;
    }

    public function fail(string $jobId, string $workerId, int $retryDelaySeconds, string $error): ?JobState
    {
        $statement = $this->pdo->prepare(<<<'SQL'
            UPDATE jobs
            SET state = CASE WHEN attempts >= max_attempts THEN 'dead' ELSE 'retry_wait' END,
                available_at = CASE
                    WHEN attempts >= max_attempts THEN available_at
                    ELSE clock_timestamp() + make_interval(secs => GREATEST(:retry_delay_available, 1))
                END,
                locked_by = NULL,
                lease_expires_at = NULL,
                last_error = :last_error,
                completed_at = CASE
                    WHEN attempts >= max_attempts THEN clock_timestamp()
                    ELSE NULL
                END,
                updated_at = clock_timestamp()
            WHERE id = :id
              AND state = 'reserved'
              AND locked_by = :worker_id
              AND lease_expires_at > clock_timestamp()
            RETURNING state
            SQL);
        $statement->execute([
            'retry_delay_available' => $retryDelaySeconds,
            'last_error' => substr($error, 0, 4000),
            'id' => $jobId,
            'worker_id' => $workerId,
        ]);
        $state = $statement->fetchColumn();

        return $state === false ? null : JobState::from((string) $state);
    }
}
