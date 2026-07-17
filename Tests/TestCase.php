<?php

declare(strict_types=1);

namespace LaravelScale\Tests;

use LaravelScale\Cache\CacheServiceProvider;
use LaravelScale\Core\ScaleServiceProvider;
use LaravelScale\Index\IndexServiceProvider;
use LaravelScale\Lifecycle\LifecycleServiceProvider;
use LaravelScale\Monitor\MonitorServiceProvider;
use LaravelScale\Query\QueryServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [
            ScaleServiceProvider::class,
            QueryServiceProvider::class,
            IndexServiceProvider::class,
            CacheServiceProvider::class,
            MonitorServiceProvider::class,
            LifecycleServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $driver = (string) (env('DB_CONNECTION') ?: 'testing');

        $app['config']->set('database.default', $driver);
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);

        $app['config']->set('database.connections.sqlite', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);

        $app['config']->set('database.connections.mysql', [
            'driver' => 'mysql',
            'host' => (string) env('DB_HOST', '127.0.0.1'),
            'port' => (int) env('DB_PORT', 3306),
            'database' => (string) env('DB_DATABASE', 'laravel_scale'),
            'username' => (string) env('DB_USERNAME', 'root'),
            'password' => (string) env('DB_PASSWORD', 'secret'),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
        ]);

        $app['config']->set('database.connections.pgsql', [
            'driver' => 'pgsql',
            'host' => (string) env('DB_HOST', '127.0.0.1'),
            'port' => (int) env('DB_PORT', 5432),
            'database' => (string) env('DB_DATABASE', 'laravel_scale'),
            'username' => (string) env('DB_USERNAME', 'postgres'),
            'password' => (string) env('DB_PASSWORD', 'secret'),
            'charset' => 'utf8',
            'prefix' => '',
            'schema' => 'public',
            'sslmode' => 'prefer',
        ]);
    }
}
