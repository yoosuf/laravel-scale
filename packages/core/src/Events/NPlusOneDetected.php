<?php

declare(strict_types=1);

namespace LaravelScale\Core\Events;

class NPlusOneDetected
{
    public function __construct(
        public readonly string $fingerprint,
        public readonly int $actualQueries,
        public readonly int $expectedQueries,
        public readonly string $connection
    ) {
    }
}
