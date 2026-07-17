<?php

declare(strict_types=1);

namespace LaravelScale\Core\Support;

use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Config\Repository;
use LaravelScale\Core\Contracts\DatabaseDriverContract;
use LaravelScale\Core\Database\CockroachDriver;
use LaravelScale\Core\Database\MySqlDriver;
use LaravelScale\Core\Database\OracleDriver;
use LaravelScale\Core\Database\PostgresDriver;
use LaravelScale\Core\Database\SQLiteDriver;
use LaravelScale\Core\Database\SqlServerDriver;

class DriverManager
{
    /** @var array<string, class-string<DatabaseDriverContract>> */
    private array $drivers = [
        'mysql' => MySqlDriver::class,
        'mariadb' => MySqlDriver::class,
        'pgsql' => PostgresDriver::class,
        'sqlite' => SQLiteDriver::class,
        'sqlsrv' => SqlServerDriver::class,
        'oracle' => OracleDriver::class,
        'cockroach' => CockroachDriver::class,
    ];

    public function __construct(
        private readonly Container $container,
        private readonly Repository $config
    ) {
    }

    public function extend(string $key, string $driverClass): void
    {
        $this->drivers[$key] = $driverClass;
    }

    public function resolve(?string $connection = null): DatabaseDriverContract
    {
        $driver = (string) $this->config->get('scale.driver', 'auto');

        if ($driver === 'auto') {
            $connectionName = $connection ?? (string) $this->config->get('database.default');
            $driver = (string) $this->config->get("database.connections.$connectionName.driver", 'mysql');
        }

        $class = $this->drivers[$driver] ?? MySqlDriver::class;

        return $this->container->make($class);
    }
}
