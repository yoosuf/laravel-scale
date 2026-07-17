<?php

declare(strict_types=1);

namespace LaravelScale\Index\Services;

class IndexQueryWorkloadBuilder
{
    /**
     * @param array<int, array<string, mixed>> $queries
     * @return array<string, array<string, int>>
     */
    public function build(array $queries): array
    {
        $workload = [];

        foreach ($queries as $query) {
            $table = strtolower((string) ($query['table'] ?? ''));
            if ($table === '') {
                continue;
            }

            $sql = strtolower((string) ($query['sql'] ?? ''));
            preg_match_all('/\b(where|and|or|order by|group by|join)\s+[`"\[]?([a-zA-Z0-9_]+)[`"\]]?/i', $sql, $matches, PREG_SET_ORDER);

            foreach ($matches as $match) {
                $column = strtolower($match[2]);

                $workload[$table][$column] = ($workload[$table][$column] ?? 0) + 1;
            }
        }

        return $workload;
    }
}
