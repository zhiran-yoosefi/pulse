<?php

declare(strict_types=1);

namespace Pulse\Domain;

final readonly class JobMessage
{
    /** @param array<string, mixed> $payload */
    public function __construct(
        public string $id,
        public string $queue,
        public string $type,
        public array $payload,
        public string $idempotencyKey,
        public int $maxAttempts = 8,
    ) {
        if (trim($id) === '' || trim($idempotencyKey) === '') {
            throw new \InvalidArgumentException('Job ID and idempotency key are required.');
        }

        if (preg_match('/^[a-z][a-z0-9._-]*$/', $queue) !== 1
            || preg_match('/^[a-z][a-z0-9._-]*$/', $type) !== 1) {
            throw new \InvalidArgumentException('Queue and job type must be lowercase identifiers.');
        }

        if ($maxAttempts < 1) {
            throw new \InvalidArgumentException('A job must allow at least one attempt.');
        }

        try {
            json_encode($payload, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw new \InvalidArgumentException('Job payload must be JSON-serializable.', previous: $exception);
        }
    }

    public function payloadJson(): string
    {
        return json_encode($this->payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
    }
}
