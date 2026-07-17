<?php

declare(strict_types=1);

namespace LaravelScale\Index\Services;

use Illuminate\Contracts\Cache\Repository as CacheRepository;

class PersistedIndexWorkloadStore
{
    public function __construct(private readonly CacheRepository $cache)
    {
    }

    /**
     * @param array<string, int> $current
     * @return array<string, int>
     */
    public function merge(string $table, array $current): array
    {
        $cacheKey = 'scale:index-workload:' . strtolower($table);
        $previous = (array) $this->cache->get($cacheKey, []);

        foreach ($current as $column => $hits) {
            $previous[$column] = (int) ($previous[$column] ?? 0) + (int) $hits;
        }

        $this->cache->put($cacheKey, $previous, now()->addDays(30));

        return $previous;
    }
}
