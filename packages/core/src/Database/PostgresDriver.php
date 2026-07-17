<?php

declare(strict_types=1);

namespace LaravelScale\Core\Database;

class PostgresDriver extends AbstractDatabaseDriver
{
    /**
    * @param DbBindings $bindings
    * @return DbQueryRows
     */
    public function explainQuery(string $sql, array $bindings = [], ?string $connection = null): array
    {
        return $this->connection($connection)->select('EXPLAIN (FORMAT JSON) ' . $sql, $bindings);
    }

    /** @return DbIndexRows */
    public function getIndexes(string $table, ?string $connection = null): array
    {
        return $this->connection($connection)->select('SELECT indexname, indexdef FROM pg_indexes WHERE tablename = ?', [$table]);
    }

    /** @return DbTableNames */
    public function getTables(?string $connection = null): array
    {
        $rows = $this->connection($connection)->select("SELECT tablename FROM pg_tables WHERE schemaname = 'public'");

        return array_map(static fn ($row): string => (string) $row->tablename, $rows);
    }

    public function getTableSize(string $table, ?string $connection = null): int
    {
        return $this->scalar('SELECT COALESCE(pg_total_relation_size(?::regclass), 0)', [$table], $connection);
    }

    /** @return DbStats */
    public function getStatistics(?string $connection = null): array
    {
        $databaseSize = $this->scalar('SELECT COALESCE(pg_database_size(current_database()), 0)', [], $connection);
        $connectionCount = $this->scalar('SELECT COUNT(*) FROM pg_stat_activity WHERE datname = current_database()', [], $connection);
        $deadlocks = $this->scalar('SELECT COALESCE(deadlocks, 0) FROM pg_stat_database WHERE datname = current_database()', [], $connection);

        return [
            'tables' => count($this->getTables($connection)),
            'database_size_bytes' => $databaseSize,
            'connection_count' => $connectionCount,
            'deadlocks' => $deadlocks,
        ];
    }

    public function supportsPartitioning(): bool
    {
        return true;
    }

    public function supportsCompression(): bool
    {
        return false;
    }
}
