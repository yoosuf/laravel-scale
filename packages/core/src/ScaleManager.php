<?php

declare(strict_types=1);

namespace LaravelScale\Core;

use Closure;
use Illuminate\Contracts\Container\Container;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\LazyCollection;
use LaravelScale\Core\Contracts\AnalyzerContract;
use LaravelScale\Core\Contracts\HealthCheckContract;
use LaravelScale\Core\Contracts\ScalePluginContract;
use LaravelScale\Core\Events\HealthScoreChanged;
use LaravelScale\Core\Support\DriverManager;
use LaravelScale\Core\Support\ScaleScoreEngine;

class ScaleManager
{
    /** @var array<int, class-string<ScalePluginContract>> */
    private array $plugins = [];

    private ?int $lastScore = null;

    public function __construct(
        private readonly Container $container,
        private readonly DriverManager $driverManager,
        private readonly ScaleScoreEngine $scoreEngine
    ) {
    }

    /** @return array<string, array<string, mixed>> */
    public function analyze(): array
    {
        $results = [];

        foreach ($this->container->tagged('scale.analyzers') as $analyzer) {
            if ($analyzer instanceof AnalyzerContract) {
                $results[$analyzer->key()] = $analyzer->analyze();
            }
        }

        return $results;
    }

    /** @return array<string, int> */
    public function health(): array
    {
        $scores = [];

        foreach ($this->container->tagged('scale.health-checks') as $check) {
            if ($check instanceof HealthCheckContract) {
                $scores[$check->key()] = $check->check();
            }
        }

        return $scores;
    }

    /** @return array{analysis: array<string, array<string, mixed>>, health: array<string, int>, score: array{database: int, queries: int, memory: int, cache: int, total: int}} */
    public function report(): array
    {
        return [
            'analysis' => $this->analyze(),
            'health' => $this->health(),
            'score' => $this->score(),
        ];
    }

    /** @return array{database: int, queries: int, memory: int, cache: int, total: int} */
    public function score(): array
    {
        $score = $this->scoreEngine->score($this->health());

        if ($this->lastScore !== null && $this->lastScore !== (int) $score['total']) {
            $this->container['events']->dispatch(new HealthScoreChanged($this->lastScore, (int) $score['total']));
        }

        $this->lastScore = (int) $score['total'];

        return $score;
    }

    public function chunk(string $modelClass, int $size = 1000, ?Closure $callback = null): int
    {
        /** @var Model $model */
        $model = new $modelClass();
        $processed = 0;

        $model->newQuery()->chunkById($size, function ($rows) use (&$processed, $callback): void {
            $processed += $rows->count();

            if ($callback !== null) {
                $callback($rows);
            }
        });

        return $processed;
    }

    /** @return LazyCollection<int, Model> */
    public function cursor(string $modelClass, int $limit = 10000): LazyCollection
    {
        /** @var Model $model */
        $model = new $modelClass();

        return $model->newQuery()->cursor()->take($limit);
    }

    public function extendDatabaseDriver(string $key, string $driverClass): void
    {
        $this->driverManager->extend($key, $driverClass);
    }

    public function registerPlugin(string $pluginClass): void
    {
        if (! is_subclass_of($pluginClass, ScalePluginContract::class)) {
            throw new \InvalidArgumentException('Plugin must implement ScalePluginContract');
        }

        $this->plugins[] = $pluginClass;

        /** @var ScalePluginContract $plugin */
        $plugin = $this->container->make($pluginClass);
        $plugin->register($this->container);
    }

    public function bootPlugins(): void
    {
        foreach ($this->plugins as $pluginClass) {
            /** @var ScalePluginContract $plugin */
            $plugin = $this->container->make($pluginClass);
            $plugin->boot($this->container);
        }
    }
}
