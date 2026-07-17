<?php

declare(strict_types=1);

namespace LaravelScale\Monitor;

use Illuminate\Support\ServiceProvider;
use LaravelScale\Monitor\Analyzers\DatabaseAnalyzer;
use LaravelScale\Monitor\Health\DatabaseHealthCheck;
use LaravelScale\Monitor\Health\IndexHealthCheck;
use LaravelScale\Monitor\Health\QueryHealthCheck;
use LaravelScale\Monitor\Health\StorageHealthCheck;

class MonitorServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(DatabaseAnalyzer::class);
        $this->app->tag([DatabaseAnalyzer::class], 'scale.analyzers');

        $checks = [
            DatabaseHealthCheck::class,
            QueryHealthCheck::class,
            IndexHealthCheck::class,
            StorageHealthCheck::class,
        ];

        foreach ($checks as $check) {
            $this->app->singleton($check);
        }

        $this->app->tag($checks, 'scale.health-checks');
    }
}
