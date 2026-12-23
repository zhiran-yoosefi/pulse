<?php

declare(strict_types=1);

namespace Pulse\Domain;

enum JobState: string
{
    case Pending = 'pending';
    case Reserved = 'reserved';
    case RetryWait = 'retry_wait';
    case Succeeded = 'succeeded';
    case Dead = 'dead';

    public function isTerminal(): bool
    {
        return $this === self::Succeeded || $this === self::Dead;
    }

    public function canTransitionTo(self $next): bool
    {
        return match ($this) {
            self::Pending => $next === self::Reserved,
            self::Reserved => in_array($next, [self::Succeeded, self::RetryWait, self::Dead], true),
            self::RetryWait => $next === self::Reserved,
            self::Succeeded, self::Dead => false,
        };
    }
}
