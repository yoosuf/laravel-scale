<?php

declare(strict_types=1);

namespace LaravelScale\Monitor\Health;

use Illuminate\Contracts\Events\Dispatcher;
use LaravelScale\Core\Contracts\HealthCheckContract;
use LaravelScale\Core\Events\StorageWarning;
use LaravelScale\Core\Support\DriverManager;

class StorageHealthCheck implements HealthCheckContract
{
    public function __construct(
        private readonly DriverManager $drivers,
        private readonly Dispatcher $events
    ) {
    }

    public function key(): string
    {
        return 'storage';
    }

    public function check(): int
    {
        $driver = $this->drivers->resolve();
        $tables = $driver->getTables();
        $threshold = 1_000_000_000;
        $score = 100;

        foreach ($tables as $table) {
            $size = $driver->getTableSize($table);
            if ($size > $threshold) {
                $score -= 5;
                $this->events->dispatch(new StorageWarning($table, $size, $threshold));
            }
        }

        return max(0, $score);
    }
}
