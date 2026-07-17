<?php

declare(strict_types=1);

namespace LaravelScale\Monitor\Health;

use LaravelScale\Core\Contracts\HealthCheckContract;
use LaravelScale\Index\Analyzers\IndexAnalyzer;

class IndexHealthCheck implements HealthCheckContract
{
    public function __construct(private readonly IndexAnalyzer $analyzer)
    {
    }

    public function key(): string
    {
        return 'indexes';
    }

    public function check(): int
    {
        $result = $this->analyzer->analyze();
        $missing = count($result['missing_indexes'] ?? []);

        return max(50, 100 - ($missing * 5));
    }
}
