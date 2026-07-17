<?php

declare(strict_types=1);

namespace LaravelScale\Cache\Analyzers;

use LaravelScale\Core\Contracts\AnalyzerContract;
use LaravelScale\Query\Services\QueryCollector;

class CacheAnalyzer implements AnalyzerContract
{
    public function __construct(private readonly QueryCollector $collector)
    {
    }

    public function key(): string
    {
        return 'cache';
    }

    /** @return array{recommendations: array<int, array<string, mixed>>} */
    public function analyze(): array
    {
        $recommendations = [];
        /** @var array<string, array{count: int, time_sum: float}> $fingerprints */
        $fingerprints = [];

        foreach ($this->collector->all() as $query) {
            $fingerprint = (string) $query['fingerprint'];
            $fingerprints[$fingerprint]['count'] = ($fingerprints[$fingerprint]['count'] ?? 0) + 1;
            $fingerprints[$fingerprint]['time_sum'] = ($fingerprints[$fingerprint]['time_sum'] ?? 0.0) + (float) $query['time_ms'];
        }

        foreach ($fingerprints as $fingerprint => $stats) {
            if ($stats['count'] >= 25) {
                $avg = $stats['time_sum'] / $stats['count'];

                if ($avg >= 50.0) {
                    $recommendations[] = [
                        'fingerprint' => $fingerprint,
                        'executions' => $stats['count'],
                        'average_ms' => round($avg, 2),
                        'recommendation' => 'Cache for 5 minutes',
                        'supported_stores' => ['redis', 'memcached', 'database'],
                    ];
                }
            }
        }

        return [
            'recommendations' => $recommendations,
        ];
    }
}
