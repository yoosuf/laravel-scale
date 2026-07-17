<?php

declare(strict_types=1);

namespace LaravelScale\Monitor\Health;

use LaravelScale\Core\Contracts\HealthCheckContract;
use LaravelScale\Core\Support\DriverManager;

class DatabaseHealthCheck implements HealthCheckContract
{
    public function __construct(private readonly DriverManager $drivers)
    {
    }

    public function key(): string
    {
        return 'database';
    }

    public function check(): int
    {
        $stats = $this->drivers->resolve()->getStatistics();
        $tables = (int) ($stats['tables'] ?? 0);

        if ($tables <= 0) {
            return 70;
        }

        return min(100, 80 + min(20, $tables));
    }
}
