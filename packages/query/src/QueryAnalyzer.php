<?php

declare(strict_types=1);

namespace LaravelScale\Query;

use Illuminate\Contracts\Events\Dispatcher;
use LaravelScale\Core\Contracts\AnalyzerContract;
use LaravelScale\Core\Events\SlowQueryDetected;
use LaravelScale\Query\Services\DuplicateQueryDetector;
use LaravelScale\Query\Services\NPlusOneDetector;
use LaravelScale\Query\Services\QueryCollector;

class QueryAnalyzer implements AnalyzerContract
{
    public function __construct(
        private readonly QueryCollector $collector,
        private readonly Dispatcher $events,
        private readonly DuplicateQueryDetector $duplicateDetector,
        private readonly NPlusOneDetector $nPlusOneDetector
    ) {
    }

    public function key(): string
    {
        return 'queries';
    }

    /** @return array<string, mixed> */
    public function analyze(): array
    {
        $rows = $this->collector->all();
        $grouped = [];
        $relationGrouped = [];
        $nPlusOneEnabled = (bool) config('scale.enabled', true);

        foreach ($rows as $row) {
            $grouped[$row['fingerprint']][] = $row;

            $relation = (string) ($row['relation'] ?? '');
            $parentModel = (string) ($row['parent_model'] ?? '');
            if ($relation !== '' && $parentModel !== '') {
                $relationKey = strtolower($parentModel . '|' . $relation . '|' . ((string) ($row['route'] ?? 'cli')));
                $relationGrouped[$relationKey][] = $row;
            }

            if ((float) $row['time_ms'] >= (float) ($row['slow_threshold_ms'] ?? 500)) {
                $this->events->dispatch(new SlowQueryDetected(
                    (string) $row['sql'],
                    (float) $row['time_ms'],
                    (string) $row['connection'],
                    (string) $row['fingerprint']
                ));
            }
        }

        $duplicates = $this->duplicateDetector->detect($grouped);
        $nPlusOne = $this->nPlusOneDetector->detect($grouped, $relationGrouped, $nPlusOneEnabled);

        return [
            'total' => count($rows),
            'duplicates' => $duplicates,
            'n_plus_one' => $nPlusOne,
            'failed_queries' => $this->collector->failures(),
            'deadlocks_runtime_window' => $this->collector->deadlockCount(),
            'deadlocks' => $this->collector->deadlockCount(),
            'slow_queries' => array_values(array_filter($rows, static fn (array $row): bool => (float) $row['time_ms'] >= (float) ($row['slow_threshold_ms'] ?? 500))),
        ];
    }
}
