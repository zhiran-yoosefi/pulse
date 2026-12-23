<?php

declare(strict_types=1);

namespace Pulse\Runtime;

interface JobHandler
{
    /** @param array<string, mixed> $payload */
    public function handle(array $payload): void;
}
