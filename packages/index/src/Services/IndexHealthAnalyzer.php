<?php

declare(strict_types=1);

namespace LaravelScale\Index\Services;

use LaravelScale\Core\Contracts\DatabaseDriverContract;

class IndexHealthAnalyzer
{
    public function __construct(
        private readonly PersistedIndexWorkloadStore $workloadStore,
        private readonly IndexMetadataParser $metadataParser
    ) {
    }

    /**
     * @param array<int, string> $tables
     * @param array<string, array<string, int>> $queryWorkload
     * @return array{duplicate_indexes: array<int, array<string, mixed>>, unused_indexes: array<int, array<string, mixed>>}
     */
    public function analyze(DatabaseDriverContract $driver, array $tables, array $queryWorkload): array
    {
        $duplicateIndexes = [];
        $unusedIndexes = [];

        foreach ($tables as $table) {
            $definitions = [];
            $tableWorkload = $this->workloadStore->merge($table, $queryWorkload[$table] ?? []);
            $indexColumnsByName = [];

            foreach ($driver->getIndexes($table) as $index) {
                $normalized = $this->metadataParser->normalizeDefinition($index);
                if ($normalized === '') {
                    continue;
                }

                $definitions[$normalized] = ($definitions[$normalized] ?? 0) + 1;

                $indexName = $this->metadataParser->normalizeName($index, count($indexColumnsByName));
                $columns = $this->metadataParser->extractColumns($index);
                if ($columns !== []) {
                    $indexColumnsByName[$indexName] = $columns;
                }
            }

            foreach ($definitions as $definition => $count) {
                if ($count > 1) {
                    $duplicateIndexes[] = [
                        'table' => $table,
                        'definition' => $definition,
                        'count' => $count,
                    ];
                }
            }

            foreach ($indexColumnsByName as $indexName => $columns) {
                $firstColumn = strtolower($columns[0]);
                $usageCount = (int) ($tableWorkload[$firstColumn] ?? 0);

                if ($usageCount > 0 || str_contains($indexName, 'primary')) {
                    continue;
                }

                $unusedIndexes[] = [
                    'table' => $table,
                    'index' => $indexName,
                    'columns' => $columns,
                    'workload_hits' => $usageCount,
                    'recommendation' => 'Candidate unused index. Verify with longer sampling window before dropping.',
                    'confidence' => 'medium',
                ];
            }
        }

        return [
            'duplicate_indexes' => $duplicateIndexes,
            'unused_indexes' => $unusedIndexes,
        ];
    }
}
