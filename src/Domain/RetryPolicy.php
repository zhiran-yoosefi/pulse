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

        if (is_finite($jitterRatio) === false || $jitterRatio < 0 || $jitterRatio > 1) {
            throw new \InvalidArgumentException('Jitter ratio must be finite and between 0 and 1.');
        }
    }

    public function delayForAttempt(int $attempt, ?float $jitterSample = null): int
    {
        if ($attempt < 1) {
            throw new \InvalidArgumentException('Attempt numbers start at one.');
        }

        $ceiling = $this->baseDelaySeconds;
        for ($i = 1; $i < $attempt && $ceiling < $this->maxDelaySeconds; $i++) {
            if ($ceiling > intdiv($this->maxDelaySeconds, 2)) {
                $ceiling = $this->maxDelaySeconds;
                break;
            }

            $ceiling = min($this->maxDelaySeconds, $ceiling * 2);
        }

        $sample = $jitterSample ?? random_int(0, 1_000_000) / 1_000_000;
        if (is_finite($sample) === false || $sample < 0 || $sample > 1) {
            throw new \InvalidArgumentException('Jitter sample must be finite and between 0 and 1.');
        }

        $factor = 1 - $this->jitterRatio + (2 * $this->jitterRatio * $sample);
        $jittered = $ceiling * $factor;

        return max(1, min($this->maxDelaySeconds, (int) round($jittered)));
    }

    public function shouldRetry(int $attempt): bool
    {
        if ($attempt < 1) {
            throw new \InvalidArgumentException('Attempt numbers start at one.');
        }

        return $attempt < $this->maxAttempts;
    }
}
