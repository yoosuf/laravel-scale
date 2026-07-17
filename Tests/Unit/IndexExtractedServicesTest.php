<?php

declare(strict_types=1);

use Illuminate\Contracts\Cache\Repository as CacheRepository;
use LaravelScale\Core\Contracts\DatabaseDriverContract;
use LaravelScale\Core\Events\IndexRecommendationCreated;
use LaravelScale\Index\Services\CompositeIndexRecommendationDetector;
use LaravelScale\Index\Services\IndexExplainColumnExtractor;
use LaravelScale\Index\Services\IndexExplainWorkloadBuilder;
use LaravelScale\Index\Services\IndexHealthAnalyzer;
use LaravelScale\Index\Services\IndexMetadataParser;
use LaravelScale\Index\Services\IndexQueryWorkloadBuilder;
use LaravelScale\Index\Services\PersistedIndexWorkloadStore;
use LaravelScale\Tests\TestCase;

uses(TestCase::class);

it('builds query workload from sql predicates', function (): void {
    $builder = new IndexQueryWorkloadBuilder();

    $workload = $builder->build([
        ['table' => 'users', 'sql' => 'select * from users where email = ? order by created_at desc'],
        ['table' => 'users', 'sql' => 'select * from users where email = ?'],
    ]);

    expect($workload['users']['email'])->toBe(2)
        ->and($workload['users']['created_at'])->toBe(1);
});

it('extracts candidate columns from explain payloads', function (): void {
    $extractor = new IndexExplainColumnExtractor();

    $columns = $extractor->extract([
        ['Extra' => 'Using where email = const and org_id = 10'],
        ['detail' => 'Filter: status = active'],
    ]);

    expect($columns)->toContain('email')
        ->and($columns)->toContain('org_id')
        ->and($columns)->toContain('status');
});

it('builds explain workload from sampled representative queries', function (): void {
    config()->set('scale.index.explain_sampling_rate', 100);

    $driver = new class () implements DatabaseDriverContract {
        /**
         * @param array<int, mixed> $bindings
         * @return array<int, mixed>
         */
        public function explainQuery(string $sql, array $bindings = [], ?string $connection = null): array
        {
            return [['detail' => 'Filter: email = const and org_id = 2']];
        }

        /** @return array<int, object> */
        public function getIndexes(string $table, ?string $connection = null): array
        {
            return [];
        }

        /** @return array<int, string> */
        public function getTables(?string $connection = null): array
        {
            return [];
        }

        public function getTableSize(string $table, ?string $connection = null): int
        {
            return 0;
        }

        /** @return array<string, mixed> */
        public function getStatistics(?string $connection = null): array
        {
            return [];
        }

        public function supportsPartitioning(): bool
        {
            return false;
        }

        public function supportsCompression(): bool
        {
            return false;
        }
    };

    $builder = new IndexExplainWorkloadBuilder(new IndexExplainColumnExtractor());

    $workload = $builder->build([
        ['fingerprint' => 'a', 'table' => 'users', 'sql' => 'select * from users where email = ?', 'bindings' => []],
        ['fingerprint' => 'a', 'table' => 'users', 'sql' => 'select * from users where email = ?', 'bindings' => []],
    ], $driver);

    expect($workload['users']['email'])->toBe(1)
        ->and($workload['users']['org_id'])->toBe(1);
});

it('detects composite index recommendations and dispatches events', function (): void {
    $dispatcher = app('events');
    $detector = new CompositeIndexRecommendationDetector($dispatcher);

    $events = 0;
    $dispatcher->listen(IndexRecommendationCreated::class, function () use (&$events): void {
        $events++;
    });

    $recommendations = $detector->detect([
        ['sql' => 'select * from users where account_id = ? order by created_at desc'],
        ['sql' => 'select * from users where account_id = ? order by created_at desc'],
    ]);

    expect($recommendations)->toHaveCount(1)
        ->and($recommendations[0]['table'])->toBe('users')
        ->and($events)->toBe(1);
});

it('parses index metadata and computes health signals', function (): void {
    $metadataParser = new IndexMetadataParser();

    expect($metadataParser->extractColumns((object) ['indexdef' => 'CREATE INDEX idx_email ON users (email, org_id)']))
        ->toBe(['email', 'org_id']);

    /** @var CacheRepository $cache */
    $cache = app('cache.store');
    $store = new PersistedIndexWorkloadStore($cache);

    $driver = new class () implements DatabaseDriverContract {
        /**
         * @param array<int, mixed> $bindings
         * @return array<int, mixed>
         */
        public function explainQuery(string $sql, array $bindings = [], ?string $connection = null): array
        {
            return [];
        }

        /** @return array<int, object> */
        public function getIndexes(string $table, ?string $connection = null): array
        {
            return [
                (object) ['name' => 'idx_email_a', 'indexdef' => 'CREATE INDEX idx_email_a ON users (email)'],
                (object) ['name' => 'idx_email_b', 'indexdef' => 'CREATE INDEX idx_email_a ON users (email)'],
                (object) ['name' => 'idx_unused', 'indexdef' => 'CREATE INDEX idx_unused ON users (legacy_col)'],
                (object) ['name' => 'PRIMARY', 'indexdef' => 'PRIMARY KEY (id)'],
            ];
        }

        /** @return array<int, string> */
        public function getTables(?string $connection = null): array
        {
            return ['users'];
        }

        public function getTableSize(string $table, ?string $connection = null): int
        {
            return 0;
        }

        /** @return array<string, mixed> */
        public function getStatistics(?string $connection = null): array
        {
            return [];
        }

        public function supportsPartitioning(): bool
        {
            return false;
        }

        public function supportsCompression(): bool
        {
            return false;
        }
    };

    $analyzer = new IndexHealthAnalyzer($store, $metadataParser);
    $health = $analyzer->analyze($driver, ['users'], ['users' => ['email' => 4]]);

    expect($health['duplicate_indexes'])->toHaveCount(1)
        ->and($health['unused_indexes'])->toHaveCount(1)
        ->and($health['unused_indexes'][0]['index'])->toBe('idx_unused');
});
