<?php

declare(strict_types=1);

namespace LaravelScale\Query\Services;

class DuplicateQueryDetector
{
    /**
     * @param array<string, array<int, array<string, mixed>>> $grouped
     * @return array<int, array<string, mixed>>
     */
    public function detect(array $grouped): array
    {
        $duplicates = [];

        foreach ($grouped as $fingerprint => $instances) {
            $count = count($instances);
            if ($count <= 1) {
                continue;
            }

            $avg = array_sum(array_column($instances, 'time_ms')) / $count;
            $severity = $count >= 50 || $avg >= 100 ? 'high' : 'medium';
            $duplicates[] = [
                'fingerprint' => $fingerprint,
                'count' => $count,
                'avg_time_ms' => $avg,
                'severity' => $severity,
                'recommendation' => $count >= 50
                    ? 'High duplication detected. Use eager loading, request-scoped caching, or pre-aggregated reads.'
                    : 'Use eager loading or caching when repeated many times.',
            ];
        }

        return $duplicates;
    }
}
