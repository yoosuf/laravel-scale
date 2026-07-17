<?php

declare(strict_types=1);

namespace LaravelScale\Index\Services;

use LaravelScale\Core\Contracts\DatabaseDriverContract;

class IndexExplainWorkloadBuilder
{
    public function __construct(private readonly IndexExplainColumnExtractor $columnExtractor)
    {
    }

    /**
     * @param array<int, array<string, mixed>> $queries
     * @return array<string, array<string, int>>
     */
    public function build(array $queries, DatabaseDriverContract $driver): array
    {
        $rate = max(0, min(100, (int) config('scale.index.explain_sampling_rate', 25)));
        if ($rate === 0) {
            return [];
        }

        $representatives = [];
        foreach ($queries as $query) {
            $fingerprint = (string) ($query['fingerprint'] ?? '');
            if ($fingerprint === '' || isset($representatives[$fingerprint])) {
                continue;
            }

            if ($rate < 100 && random_int(1, 100) > $rate) {
                continue;
            }

            $representatives[$fingerprint] = $query;
        }

        $workload = [];
        foreach ($representatives as $query) {
            $table = strtolower((string) ($query['table'] ?? ''));
            if ($table === '') {
                continue;
            }

            try {
                $planRows = $driver->explainQuery(
                    (string) ($query['sql'] ?? ''),
                    (array) ($query['bindings'] ?? []),
                    isset($query['connection']) ? (string) $query['connection'] : null
                );
            } catch (\Throwable) {
                continue;
            }

            foreach ($this->columnExtractor->extract($planRows) as $column) {
                $workload[$table][$column] = ($workload[$table][$column] ?? 0) + 1;
            }
        }

        return $workload;
    }
}
