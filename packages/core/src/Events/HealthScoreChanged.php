<?php

declare(strict_types=1);

namespace LaravelScale\Core\Events;

class HealthScoreChanged
{
    public function __construct(
        public readonly int $previous,
        public readonly int $current
    ) {
    }
}
