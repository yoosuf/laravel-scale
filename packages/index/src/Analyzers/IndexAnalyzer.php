<?php

declare(strict_types=1);

namespace LaravelScale\Index\Analyzers;

use LaravelScale\Core\Contracts\AnalyzerContract;
use LaravelScale\Core\Support\DriverManager;
use LaravelScale\Index\Services\CompositeIndexRecommendationDetector;
use LaravelScale\Index\Services\IndexExplainWorkloadBuilder;
use LaravelScale\Index\Services\IndexHealthAnalyzer;
use LaravelScale\Index\Services\IndexQueryWorkloadBuilder;
use LaravelScale\Query\Services\QueryCollector;

class IndexAnalyzer implements AnalyzerContract
{
    public function __construct(
        private readonly DriverManager $driverManager,
        private readonly QueryCollector $collector,
        private readonly CompositeIndexRecommendationDetector $compositeDetector,
        private readonly IndexQueryWorkloadBuilder $queryWorkloadBuilder,
        private readonly IndexExplainWorkloadBuilder $explainWorkloadBuilder,
        private readonly IndexHealthAnalyzer $indexHealthAnalyzer
    ) {
    }

    public function key(): string
    {
        return 'indexes';
    }

    /** @return array<string, mixed> */
    public function analyze(): array
    {
        $queries = $this->collector->all();
        $driver = $this->driverManager->resolve();
        $tables = $driver->getTables();
        $queryWorkload = $this->queryWorkloadBuilder->build($queries);
        $explainWorkload = $this->explainWorkloadBuilder->build($queries, $driver);

        foreach ($explainWorkload as $table => $columns) {
            foreach ($columns as $column => $count) {
                $queryWorkload[$table][$column] = (int) ($queryWorkload[$table][$column] ?? 0) + (int) $count;
            }
        }

        $recommendations = $this->compositeDetector->detect($queries);
        $indexHealth = $this->indexHealthAnalyzer->analyze($driver, $tables, $queryWorkload);

        return [
            'missing_indexes' => $recommendations,
            'duplicate_indexes' => $indexHealth['duplicate_indexes'],
            'unused_indexes' => $indexHealth['unused_indexes'],
            'tables_analyzed' => count($tables),
        ];
    }
}
