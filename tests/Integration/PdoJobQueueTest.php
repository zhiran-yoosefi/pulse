<?php

declare(strict_types=1);

namespace Pulse\Tests\Integration;

use DomainException;
use PDO;
use PHPUnit\Framework\TestCase;
use Pulse\Domain\JobMessage;
use Pulse\Domain\JobState;
use Pulse\Domain\RetryPolicy;
use Pulse\Runtime\JobHandler;
use Pulse\Runtime\PdoJobQueue;
use Pulse\Runtime\Worker;

final class PdoJobQueueTest extends TestCase
{
    private PDO $pdo;

    private PdoJobQueue $queue;

    protected function setUp(): void
    {
        $dsn = getenv('PULSE_TEST_DSN');
        if ($dsn === false || $dsn === '') {
            self::markTestSkipped('Set PULSE_TEST_DSN to run PostgreSQL integration tests.');
        }

        $dsn = (string) $dsn;
        $this->pdo = new PDO(
            $dsn,
            getenv('PULSE_TEST_USER') ?: 'postgres',
            getenv('PULSE_TEST_PASSWORD') ?: 'postgres',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
        );
        $this->pdo->exec('DELETE FROM jobs');
        $this->queue = new PdoJobQueue($this->pdo);
    }

    public function test_enqueue_is_idempotent_for_the_same_message(): void
    {
        $message = $this->message(['z' => 1, 'a' => ['second' => 2, 'first' => 1]], 'stable-key');

        self::assertTrue($this->queue->enqueue($message));
        self::assertFalse($this->queue->enqueue($message));
    }

    public function test_reusing_an_idempotency_key_for_different_payload_is_rejected(): void
    {
        $this->queue->enqueue($this->message(['amount' => 100], 'same-key'));

        $this->expectException(DomainException::class);
        $this->queue->enqueue($this->message(['amount' => 200], 'same-key'));
    }

    public function test_worker_lease_can_be_claimed_and_acknowledged(): void
    {
        $message = $this->message(['invoice_id' => 'inv-42']);
        $this->queue->enqueue($message);

        $reserved = $this->queue->reserve('default', 'worker-a', 30);
        self::assertNotNull($reserved);
        self::assertSame($message->id, $reserved->message->id);
        self::assertSame(1, $reserved->attempt);

        self::assertFalse($this->queue->acknowledge($message->id, 'worker-b'));
        self::assertTrue($this->queue->acknowledge($message->id, 'worker-a'));
        self::assertFalse($this->queue->acknowledge($message->id, 'worker-a'));

        $statement = $this->pdo->query(sprintf('SELECT state FROM jobs WHERE id = %s', $this->pdo->quote($message->id)));
        self::assertNotFalse($statement);
        self::assertSame(JobState::Succeeded->value, $statement->fetchColumn());
    }

    public function test_skip_locked_allows_another_worker_to_claim_the_next_job(): void
    {
        $first = $this->message(['sequence' => 1], 'concurrency:first');
        $second = $this->message(['sequence' => 2], 'concurrency:second');
        $this->queue->enqueue($first);
        $this->queue->enqueue($second);

        $older = $this->pdo->prepare(
            "UPDATE jobs SET created_at = clock_timestamp() - INTERVAL '1 minute' WHERE id = :id",
        );
        $older->execute(['id' => $first->id]);

        $this->pdo->beginTransaction();
        try {
            $lock = $this->pdo->prepare('SELECT id FROM jobs WHERE id = :id FOR UPDATE');
            $lock->execute(['id' => $first->id]);
            self::assertSame($first->id, $lock->fetchColumn());

            $dsn = (string) getenv('PULSE_TEST_DSN');
            $otherConnection = new PDO(
                $dsn,
                getenv('PULSE_TEST_USER') ?: 'postgres',
                getenv('PULSE_TEST_PASSWORD') ?: 'postgres',
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
            );
            $otherQueue = new PdoJobQueue($otherConnection);
            $reserved = $otherQueue->reserve('default', 'worker-concurrent', 30);

            self::assertNotNull($reserved);
            self::assertSame($second->id, $reserved->message->id);
        } finally {
            $this->pdo->rollBack();
        }
    }

    public function test_worker_runs_a_handler_and_acknowledges_the_job(): void
    {
        $message = $this->message(['invoice_id' => 'inv-worker'], 'worker:success');
        $this->queue->enqueue($message);

        $handler = new RecordingJobHandler;
        $worker = new Worker($this->queue, new RetryPolicy);

        self::assertTrue($worker->runOnce(
            'default',
            'worker-runtime',
            static fn (string $type): JobHandler => $handler,
        ));
        self::assertSame([['invoice_id' => 'inv-worker']], $handler->handledPayloads);

        $statement = $this->pdo->prepare('SELECT state FROM jobs WHERE id = :id');
        $statement->execute(['id' => $message->id]);
        self::assertSame(JobState::Succeeded->value, $statement->fetchColumn());
    }


    public function test_worker_records_handler_failure_and_dead_letters_final_attempt(): void
    {
        $message = new JobMessage(
            sprintf(
                '%08x-%04x-4%03x-8%03x-%012x',
                random_int(0, 0xFFFFFFFF),
                random_int(0, 0xFFFF),
                random_int(0, 0xFFF),
                random_int(0, 0xFFF),
                random_int(0, 0xFFFFFFFFFFFF),
            ),
            'default',
            'invoice.fail',
            ['invoice_id' => 'inv-failure'],
            'worker:failure',
            1,
        );
        $this->queue->enqueue($message);
        $worker = new Worker($this->queue, new RetryPolicy);

        self::assertTrue($worker->runOnce(
            'default',
            'worker-failing',
            static fn (string $type): JobHandler => new FailingJobHandler,
        ));

        $statement = $this->pdo->prepare('SELECT state FROM jobs WHERE id = :id');
        $statement->execute(['id' => $message->id]);
        self::assertSame(JobState::Dead->value, $statement->fetchColumn());
    }

    public function test_failed_final_attempt_moves_to_dead_letter_state(): void
    {
        $message = new JobMessage(
            sprintf(
                '%08x-%04x-4%03x-8%03x-%012x',
                random_int(0, 0xFFFFFFFF),
                random_int(0, 0xFFFF),
                random_int(0, 0xFFF),
                random_int(0, 0xFFF),
                random_int(0, 0xFFFFFFFFFFFF),
            ),
            'default',
            'invoice.process',
            ['invoice_id' => 'inv-final'],
            'final-attempt-key',
            1,
        );
        $this->queue->enqueue($message);
        $reserved = $this->queue->reserve('default', 'worker-final', 30);
        self::assertNotNull($reserved);

        self::assertSame(
            JobState::Dead,
            $this->queue->fail($message->id, 'worker-final', 5, 'terminal failure'),
        );
    }

    /** @param array<string, mixed> $payload */
    private function message(array $payload, string $key = 'integration:fixed'): JobMessage
    {
        return new JobMessage(
            sprintf(
                '%08x-%04x-4%03x-8%03x-%012x',
                random_int(0, 0xFFFFFFFF),
                random_int(0, 0xFFFF),
                random_int(0, 0xFFF),
                random_int(0, 0xFFF),
                random_int(0, 0xFFFFFFFFFFFF),
            ),
            'default',
            'invoice.process',
            $payload,
            $key,
        );
    }
}

final class RecordingJobHandler implements JobHandler
{
    /** @var list<array<string, mixed>> */
    public array $handledPayloads = [];

    public function handle(array $payload): void
    {
        $this->handledPayloads[] = $payload;
    }
}

final class FailingJobHandler implements JobHandler
{
    public function handle(array $payload): void
    {
        throw new \RuntimeException('simulated handler failure');
    }
}
