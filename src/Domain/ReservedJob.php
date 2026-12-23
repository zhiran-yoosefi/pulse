<?php

declare(strict_types=1);

namespace Pulse\Domain;

final readonly class ReservedJob
{
    public function __construct(
        public JobMessage $message,
        public int $attempt,
    ) {
        if ($attempt < 1 || $attempt > $message->maxAttempts) {
            throw new \InvalidArgumentException('Reserved attempt is outside the job retry budget.');
        }
    }
}
