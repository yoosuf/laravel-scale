<?php

declare(strict_types=1);

namespace LaravelScale\Lifecycle;

use Illuminate\Support\ServiceProvider;
use LaravelScale\Lifecycle\Commands\ScaleArchiveCommand;
use LaravelScale\Lifecycle\Commands\ScaleCleanupCommand;
use LaravelScale\Lifecycle\Services\ArchivedRowDeleter;
use LaravelScale\Lifecycle\Services\ArchiveOptionsResolver;
use LaravelScale\Lifecycle\Services\ArchiveService;
use LaravelScale\Lifecycle\Services\CleanupService;
use LaravelScale\Lifecycle\Services\TableArchiveExecutor;

class LifecycleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ArchiveOptionsResolver::class);
        $this->app->singleton(ArchivedRowDeleter::class);
        $this->app->singleton(TableArchiveExecutor::class);
        $this->app->singleton(ArchiveService::class);
        $this->app->singleton(CleanupService::class);
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                ScaleArchiveCommand::class,
                ScaleCleanupCommand::class,
            ]);
        }
    }
}
