<?php

declare(strict_types=1);

namespace Pulse\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Pulse\Domain\JobState;

final class JobStateTest extends TestCase
{
    public function test_pending_job_can_only_be_reserved(): void
    {
        self::assertTrue(JobState::Pending->canTransitionTo(JobState::Reserved));
        self::assertFalse(JobState::Pending->canTransitionTo(JobState::Succeeded));
    }

    public function test_reserved_job_can_succeed_retry_or_die(): void
    {
        self::assertTrue(JobState::Reserved->canTransitionTo(JobState::Succeeded));
        self::assertTrue(JobState::Reserved->canTransitionTo(JobState::RetryWait));
        self::assertTrue(JobState::Reserved->canTransitionTo(JobState::Dead));
    }

    public function test_terminal_states_cannot_transition(): void
    {
        self::assertTrue(JobState::Succeeded->isTerminal());
        self::assertTrue(JobState::Dead->isTerminal());
        self::assertFalse(JobState::Succeeded->canTransitionTo(JobState::Pending));
        self::assertFalse(JobState::Dead->canTransitionTo(JobState::Reserved));
    }
}
