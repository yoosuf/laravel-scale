<?php

declare(strict_types=1);

namespace LaravelScale\Core\Events;

class StorageWarning
{
    public function __construct(
        public readonly string $table,
        public readonly int $sizeBytes,
        public readonly int $thresholdBytes
    ) {
    }
}
