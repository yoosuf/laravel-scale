<?php

declare(strict_types=1);

namespace LaravelScale\Core\Database;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Support\Facades\DB;
use LaravelScale\Core\Contracts\DatabaseDriverContract;

abstract class AbstractDatabaseDriver implements DatabaseDriverContract
{
    public function __construct(protected readonly ?ConnectionResolverInterface $resolver = null)
    {
    }

    protected function connection(?string $name = null): ConnectionInterface
    {
        return $this->resolver?->connection($name) ?? DB::connection($name);
    }

    /** @param DbBindings $bindings */
    protected function scalar(string $sql, array $bindings = [], ?string $connection = null, int $default = 0): int
    {
        $rows = $this->connection($connection)->select($sql, $bindings);

        if ($rows === []) {
            return $default;
        }

        $first = (array) $rows[0];

        return (int) array_values($first)[0];
    }

    protected function safeIdentifier(string $identifier): string
    {
        if (preg_match('/^[a-zA-Z0-9_\.]+$/', $identifier) !== 1) {
            throw new \InvalidArgumentException('Unsafe identifier supplied.');
        }

        return $identifier;
    }
}
