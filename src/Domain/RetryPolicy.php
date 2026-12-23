<?php

declare(strict_types=1);

namespace Pulse\Domain;

final readonly class RetryPolicy
{
    public function __construct(
        public int $maxAttempts = 8,
        public int $baseDelaySeconds = 2,
        public int $maxDelaySeconds = 900,
        public float $jitterRatio = 0.2,
    ) {
        if ($maxAttempts < 1 || $baseDelaySeconds < 1 || $maxDelaySeconds < $baseDelaySeconds) {
            throw new \InvalidArgumentException('Invalid retry policy bounds.');
        }
        if ($jitterRatio < 0 || $jitterRatio > 1) {
            throw new \InvalidArgumentException('Jitter ratio must be between 0 and 1.');
        }
    }

    public function delayForAttempt(int $attempt, ?float $jitterSample = null): int
    {
        if ($attempt < 1) {
            throw new \InvalidArgumentException('Attempt numbers start at one.');
        }
        $exponent = min($attempt - 1, 30);
        $ceiling = min($this->maxDelaySeconds, $this->baseDelaySeconds * (2 ** $exponent));
        $sample = $jitterSample ?? random_int(0, 1_000_000) / 1_000_000;
        if ($sample < 0 || $sample > 1) {
            throw new \InvalidArgumentException('Jitter sample must be between 0 and 1.');
        }
        $factor = 1 - $this->jitterRatio + (2 * $this->jitterRatio * $sample);
        return max(1, (int) round($ceiling * $factor));
    }

    public function shouldRetry(int $attempt): bool
    {
        return $attempt < $this->maxAttempts;
    }
}