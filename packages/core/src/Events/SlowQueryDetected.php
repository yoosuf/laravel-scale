<?php

declare(strict_types=1);

namespace LaravelScale\Core\Events;

class SlowQueryDetected
{
    public function __construct(
        public readonly string $sql,
        public readonly float $timeMs,
        public readonly string $connection,
        public readonly string $fingerprint
    ) {
    }
}
