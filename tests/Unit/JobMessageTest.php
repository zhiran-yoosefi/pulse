<?php

declare(strict_types=1);

namespace Pulse\Tests\Unit;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Pulse\Domain\JobMessage;

final class JobMessageTest extends TestCase
{
    private const JOB_ID = '123e4567-e89b-12d3-a456-426614174000';

    public function test_message_has_stable_json_payload(): void
    {
        $message = new JobMessage(
            id: self::JOB_ID,
            queue: 'emails',
            type: 'mail.send',
            payload: ['recipient' => 'user@example.test', 'attempt' => 1],
            idempotencyKey: 'mail:order-123',
        );

        self::assertSame(
            '{"recipient":"user@example.test","attempt":1}',
            $message->payloadJson(),
        );
    }

    public function test_invalid_queue_name_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new JobMessage(self::JOB_ID, 'Bad Queue', 'mail.send', [], 'key-1');
    }

    public function test_non_uuid_job_id_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new JobMessage('job-123', 'default', 'report.generate', [], 'key-1');
    }

    public function test_non_json_payload_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new JobMessage(self::JOB_ID, 'default', 'report.generate', ['value' => INF], 'key-1');
    }

    public function test_retry_budget_must_be_positive(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new JobMessage(self::JOB_ID, 'default', 'report.generate', [], 'key-1', 0);
    }
}
