<?php

declare(strict_types=1);

use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use LaravelScale\Core\Events\NPlusOneDetected;
use LaravelScale\Query\Services\DuplicateQueryDetector;
use LaravelScale\Query\Services\NPlusOneDetector;
use LaravelScale\Query\Services\QueryObservationFactory;
use LaravelScale\Query\Services\RelationContextResolver;
use LaravelScale\Query\Services\RelationSamplingDecider;
use LaravelScale\Query\Support\QueryFingerprint;
use LaravelScale\Tests\TestCase;

uses(TestCase::class);

it('applies relation sampling policy based on config', function (): void {
    $decider = new RelationSamplingDecider();

    config()->set('scale.enabled', false);
    config()->set('scale.query.relation_sampling.enabled', true);
    config()->set('scale.query.relation_sampling.rate', 100);
    expect($decider->shouldCapture(10.0))->toBeFalse();

    config()->set('scale.enabled', true);
    config()->set('scale.query.relation_sampling.enabled', true);
    config()->set('scale.query.relation_sampling.slow_only', true);
    config()->set('scale.query.slow_threshold', 100);
    expect($decider->shouldCapture(80.0))->toBeFalse();
    expect($decider->shouldCapture(120.0))->toBeTrue();
});

it('builds query observations and uses relation context only when sampling allows it', function (): void {
    $connection = DB::connection();
    $event = new QueryExecuted('select * from users where id = ?', [1], 25.0, $connection);

    $fingerprint = new QueryFingerprint();

    $disabledFactory = new QueryObservationFactory(
        $fingerprint,
        new class () extends RelationSamplingDecider {
            public function shouldCapture(float $queryTimeMs): bool
            {
                return false;
            }
        },
        new class () extends RelationContextResolver {
            public function resolve(): array
            {
                return ['parent_model' => 'App\\Models\\User', 'relation' => 'posts', 'confidence' => 0.9];
            }
        }
    );

    $disabled = $disabledFactory->fromExecuted($event);
    expect($disabled['table'])->toBe('users')
        ->and($disabled['model'])->toBe('User')
        ->and($disabled['parent_model'])->toBeNull()
        ->and($disabled['relation'])->toBeNull();

    $enabledFactory = new QueryObservationFactory(
        $fingerprint,
        new class () extends RelationSamplingDecider {
            public function shouldCapture(float $queryTimeMs): bool
            {
                return true;
            }
        },
        new class () extends RelationContextResolver {
            public function resolve(): array
            {
                return ['parent_model' => 'App\\Models\\User', 'relation' => 'posts', 'confidence' => 0.9];
            }
        }
    );

    $enabled = $enabledFactory->fromExecuted($event);
    expect($enabled['parent_model'])->toBe('App\\Models\\User')
        ->and($enabled['relation'])->toBe('posts')
        ->and($enabled['eloquent_context_confidence'])->toBe(0.9)
        ->and($enabled['fingerprint'])->toContain('id = ?');
});

it('detects duplicate queries with severity', function (): void {
    $detector = new DuplicateQueryDetector();

    $duplicates = $detector->detect([
        'select * from users where id = ?' => [
            ['time_ms' => 110.0],
            ['time_ms' => 130.0],
        ],
        'select * from posts where id = ?' => [
            ['time_ms' => 10.0],
        ],
    ]);

    expect($duplicates)->toHaveCount(1)
        ->and($duplicates[0]['severity'])->toBe('high')
        ->and($duplicates[0]['count'])->toBe(2);
});

it('detects n+1 patterns and dispatches events when enabled', function (): void {
    $dispatcher = app('events');
    $detector = new NPlusOneDetector($dispatcher);

    $dispatched = 0;
    $dispatcher->listen(NPlusOneDetected::class, function () use (&$dispatched): void {
        $dispatched++;
    });

    $result = $detector->detect(
        [
            'select * from comments where post_id = ?' => array_fill(0, 15, ['connection' => 'sqlite']),
        ],
        [
            'app\\models\\post|comments|api/posts' => [
                ['bindings' => [1], 'connection' => 'sqlite'],
                ['bindings' => [2], 'connection' => 'sqlite'],
                ['bindings' => [3], 'connection' => 'sqlite'],
                ['bindings' => [4], 'connection' => 'sqlite'],
                ['bindings' => [5], 'connection' => 'sqlite'],
            ],
        ],
        true
    );

    expect($result)->toHaveCount(2)
        ->and($result[0]['confidence'])->toBe('high')
        ->and($result[1]['confidence'])->toBe('medium')
        ->and($dispatched)->toBe(2);

    expect($detector->detect([], [], false))->toBe([]);
});
