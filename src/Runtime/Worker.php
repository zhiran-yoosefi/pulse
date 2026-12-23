<?php

declare(strict_types=1);

namespace Pulse\Runtime;

use Pulse\Domain\RetryPolicy;
use RuntimeException;
use Throwable;

final readonly class Worker
{
    private PdoJobQueue $queue;

    private RetryPolicy $retryPolicy;

    public function __construct(PdoJobQueue $queue, RetryPolicy $retryPolicy)
    {
        $this->queue = $queue;
        $this->retryPolicy = $retryPolicy;
    }

    /**
     * Resolve a job type to its handler. Returns false when no eligible job exists.
     *
     * @param  callable(string): mixed  $handlerResolver
     */
    public function runOnce(
        string $queueName,
        string $workerId,
        callable $handlerResolver,
        int $leaseSeconds = 30,
    ): bool {
        $reserved = $this->queue->reserve($queueName, $workerId, $leaseSeconds);
        if ($reserved === null) {
            return false;
        }

        try {
            $handler = $handlerResolver($reserved->message->type);
            if ($handler instanceof JobHandler === false) {
                throw new RuntimeException(sprintf('No handler is registered for job type: %s', $reserved->message->type));
            }

            $handler->handle($reserved->message->payload);

            if ($this->queue->acknowledge($reserved->message->id, $workerId) === false) {
                throw new RuntimeException('Job lease was lost before acknowledgement.');
            }
        } catch (Throwable $exception) {
            $delay = $this->retryPolicy->delayForAttempt($reserved->attempt);
            $state = $this->queue->fail(
                $reserved->message->id,
                $workerId,
                $delay,
                sprintf('%s: %s', $exception::class, $exception->getMessage()),
            );

            if ($state === null) {
                throw new RuntimeException('Job lease was lost while recording handler failure.', previous: $exception);
            }
        }

        return true;
    }
}
