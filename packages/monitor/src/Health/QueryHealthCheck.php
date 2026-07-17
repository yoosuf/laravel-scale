<?php

declare(strict_types=1);

namespace LaravelScale\Monitor\Health;

use LaravelScale\Core\Contracts\HealthCheckContract;
use LaravelScale\Query\Services\QueryCollector;

class QueryHealthCheck implements HealthCheckContract
{
    public function __construct(private readonly QueryCollector $collector)
    {
    }

    public function key(): string
    {
        return 'queries';
    }

    public function check(): int
    {
        $queries = $this->collector->all();

        if ($queries === []) {
            return 95;
        }

        $slow = count(array_filter($queries, static fn (array $query): bool => (float) $query['time_ms'] >= (float) ($query['slow_threshold_ms'] ?? 500)));
        $total = count($queries);
        $ratio = $slow / $total;
        $failures = $this->collector->failureCount();
        $deadlocks = $this->collector->deadlockCount();

        $slowPenalty = (int) round($ratio * 70);
        $failurePenalty = min(20, $failures * 2);
        $deadlockPenalty = min(20, $deadlocks * 5);

        return max(0, 100 - $slowPenalty - $failurePenalty - $deadlockPenalty);
    }
}
