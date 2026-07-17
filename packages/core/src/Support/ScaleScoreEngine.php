<?php

declare(strict_types=1);

namespace LaravelScale\Core\Support;

use Illuminate\Contracts\Config\Repository;

class ScaleScoreEngine
{
    public function __construct(private readonly ?Repository $config = null)
    {
    }

    /**
     * @param array<string, int|float> $metrics
     * @return array{database: int, queries: int, memory: int, cache: int, total: int}
     */
    public function score(array $metrics): array
    {
        $database = (int) ($metrics['database'] ?? 90);
        $queries = (int) ($metrics['queries'] ?? 90);
        $memory = (int) ($metrics['memory'] ?? 90);
        $cache = (int) ($metrics['cache'] ?? 90);
        $weights = (array) ($this->config?->get('scale.score.weights', []));

        $databaseWeight = (float) ($weights['database'] ?? 0.35);
        $queriesWeight = (float) ($weights['queries'] ?? 0.35);
        $memoryWeight = (float) ($weights['memory'] ?? 0.15);
        $cacheWeight = (float) ($weights['cache'] ?? 0.15);

        $weighted =
            ($database * $databaseWeight) +
            ($queries * $queriesWeight) +
            ($memory * $memoryWeight) +
            ($cache * $cacheWeight);

        return [
            'database' => $database,
            'queries' => $queries,
            'memory' => $memory,
            'cache' => $cache,
            'total' => max(0, min(100, (int) round($weighted))),
        ];
    }
}
