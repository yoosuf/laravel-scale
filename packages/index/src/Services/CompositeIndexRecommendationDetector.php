<?php

declare(strict_types=1);

namespace LaravelScale\Index\Services;

use Illuminate\Contracts\Events\Dispatcher;
use LaravelScale\Core\Events\IndexRecommendationCreated;

class CompositeIndexRecommendationDetector
{
    public function __construct(private readonly Dispatcher $events)
    {
    }

    /**
     * @param array<int, array<string, mixed>> $queries
     * @return array<int, array<string, mixed>>
     */
    public function detect(array $queries): array
    {
        $recommendations = [];
        $seenRecommendations = [];

        foreach ($queries as $query) {
            $sql = strtolower((string) ($query['sql'] ?? ''));

            if (! str_contains($sql, 'where') || ! str_contains($sql, 'order by')) {
                continue;
            }

            preg_match('/from\s+([a-zA-Z0-9_]+)/', $sql, $tableMatch);
            preg_match('/where\s+([a-zA-Z0-9_]+)/', $sql, $whereMatch);
            preg_match('/order by\s+([a-zA-Z0-9_]+)/', $sql, $orderMatch);

            $table = $tableMatch[1] ?? null;
            $where = $whereMatch[1] ?? null;
            $order = $orderMatch[1] ?? null;

            if ($table === null || $where === null || $order === null) {
                continue;
            }

            $signature = $table . '|' . $where . '|' . $order;
            if (isset($seenRecommendations[$signature])) {
                continue;
            }

            $seenRecommendations[$signature] = true;
            $columns = [$where, $order];
            $recommendation = [
                'table' => $table,
                'type' => 'composite',
                'columns' => $columns,
                'suggested_index' => sprintf('INDEX(%s,%s)', $where, $order),
                'estimated_improvement_percent' => 30,
            ];

            $recommendations[] = $recommendation;
            $this->events->dispatch(new IndexRecommendationCreated($table, $columns, 'Composite index opportunity', 30));
        }

        return $recommendations;
    }
}
