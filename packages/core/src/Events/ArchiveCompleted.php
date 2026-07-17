<?php

declare(strict_types=1);

namespace LaravelScale\Core\Events;

class ArchiveCompleted
{
    public function __construct(
        public readonly string $entity,
        public readonly int $affectedRows
    ) {
    }
}
