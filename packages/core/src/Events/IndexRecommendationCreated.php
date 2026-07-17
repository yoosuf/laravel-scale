<?php

declare(strict_types=1);

namespace LaravelScale\Core\Events;

class IndexRecommendationCreated
{
    /** @param array<int, string> $columns */
    public function __construct(
        public readonly string $table,
        public readonly array $columns,
        public readonly string $reason,
        public readonly ?int $estimatedImprovementPercent = null
    ) {
    }
}
