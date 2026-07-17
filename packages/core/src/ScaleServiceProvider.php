<?php

declare(strict_types=1);

namespace LaravelScale\Core;

use Illuminate\Support\ServiceProvider;
use LaravelScale\Core\Commands\ScaleDatabaseCommand;
use LaravelScale\Core\Commands\ScaleDoctorCommand;
use LaravelScale\Core\Commands\ScaleHealthCommand;
use LaravelScale\Core\Commands\ScaleIndexesCommand;
use LaravelScale\Core\Commands\ScaleQueriesCommand;
use LaravelScale\Core\Commands\ScaleReportCommand;
use LaravelScale\Core\Support\DriverManager;
use LaravelScale\Core\Support\ScaleScoreEngine;

class ScaleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/scale.php', 'scale');

        $this->app->singleton(DriverManager::class, fn ($app): DriverManager => new DriverManager($app, $app['config']));
        $this->app->singleton(ScaleScoreEngine::class, ScaleScoreEngine::class);
        $this->app->singleton(ScaleManager::class, fn ($app): ScaleManager => new ScaleManager($app, $app->make(DriverManager::class), $app->make(ScaleScoreEngine::class)));
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__ . '/../config/scale.php' => config_path('scale.php'),
        ], 'scale-config');

        if ($this->app->runningInConsole()) {
            $this->commands([
                ScaleDoctorCommand::class,
                ScaleQueriesCommand::class,
                ScaleIndexesCommand::class,
                ScaleDatabaseCommand::class,
                ScaleHealthCommand::class,
                ScaleReportCommand::class,
            ]);
        }

        $this->app->afterResolving(ScaleManager::class, static function (ScaleManager $scale): void {
            $scale->bootPlugins();
        });
    }
}
