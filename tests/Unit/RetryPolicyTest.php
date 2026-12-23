<?php

declare(strict_types=1);

namespace Pulse\Tests\Unit;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Pulse\Domain\RetryPolicy;

final class RetryPolicyTest extends TestCase
{
    public function test_delay_grows_exponentially_and_is_capped(): void
    {
        $policy = new RetryPolicy(maxAttempts: 8, baseDelaySeconds: 2, maxDelaySeconds: 10, jitterRatio: 0);
        self::assertSame(2, $policy->delayForAttempt(1, 0.5));
        self::assertSame(4, $policy->delayForAttempt(2, 0.5));
        self::assertSame(8, $policy->delayForAttempt(3, 0.5));
        self::assertSame(10, $policy->delayForAttempt(4, 0.5));
    }

    public function test_retry_budget_is_bounded(): void
    {
        $policy = new RetryPolicy(maxAttempts: 3);
        self::assertTrue($policy->shouldRetry(2));
        self::assertFalse($policy->shouldRetry(3));
    }

    public function test_invalid_attempt_is_rejected_by_delay_and_budget(): void
    {
        $policy = new RetryPolicy();

        $this->expectException(InvalidArgumentException::class);
        $policy->shouldRetry(0);
    }

    public function test_jitter_must_be_finite(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new RetryPolicy(jitterRatio: NAN);
    }

    public function test_large_attempt_number_stays_within_delay_cap(): void
    {
        $policy = new RetryPolicy(maxDelaySeconds: 3600, jitterRatio: 0);

        self::assertSame(3600, $policy->delayForAttempt(PHP_INT_MAX, 0.5));
    }

    public function test_non_finite_jitter_sample_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new RetryPolicy())->delayForAttempt(1, INF);
    }
}
