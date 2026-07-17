<?php

declare(strict_types=1);

namespace LaravelScale\Monitor\Analyzers;

use LaravelScale\Core\Contracts\AnalyzerContract;
use LaravelScale\Core\Support\DriverManager;
use LaravelScale\Query\Services\QueryCollector;

class DatabaseAnalyzer implements AnalyzerContract
{
    public function __construct(
        private readonly DriverManager $drivers,
        private readonly QueryCollector $collector
    ) {
    }

    public function key(): string
    {
        return 'database';
    }

    /** @return array<string, mixed> */
    public function analyze(): array
    {
        $driver = $this->drivers->resolve();
        $stats = $driver->getStatistics();
        $tables = $driver->getTables();
        $slowThreshold = (float) config('scale.query.slow_threshold', 500);

        $queries = $this->collector->all();
        $slowQueries = count(array_filter($queries, static fn (array $query): bool => (float) $query['time_ms'] >= $slowThreshold));
        $deadlocksNative = (int) ($stats['deadlocks'] ?? 0);
        $deadlocksRuntime = $this->collector->deadlockCount();

        $tableGrowth = [];
        $databaseSize = 0;
        $indexCount = 0;

        foreach ($tables as $table) {
            $size = $driver->getTableSize($table);
            $databaseSize += $size;
            $indexCount += count($driver->getIndexes($table));

            if ($size > 0) {
                $tableGrowth[] = [
                    'table' => $table,
                    'size_bytes' => $size,
                ];
            }
        }

        usort($tableGrowth, static fn (array $a, array $b): int => $b['size_bytes'] <=> $a['size_bytes']);

        return [
            'connection_count' => (int) ($stats['connection_count'] ?? count((array) config('database.connections', []))),
            'slow_queries' => $slowQueries,
            'table_growth' => array_slice($tableGrowth, 0, 10),
            'index_usage' => [
                'total_indexes' => $indexCount,
                'tables_with_indexes' => count($tableGrowth),
            ],
            'database_size_bytes' => (int) (($stats['database_size_bytes'] ?? 0) ?: $databaseSize),
            'failed_queries' => (int) (($stats['failed_queries'] ?? 0) + $this->collector->failureCount()),
            'deadlocks_native_total' => $deadlocksNative,
            'deadlocks_runtime_window' => $deadlocksRuntime,
            'deadlocks_combined' => $deadlocksNative + $deadlocksRuntime,
            'deadlocks' => $deadlocksNative + $deadlocksRuntime,
            'lock_wait_time_ms' => (int) ($stats['lock_wait_time_ms'] ?? 0),
        ];
    }
}
