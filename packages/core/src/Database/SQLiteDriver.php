<?php

declare(strict_types=1);

namespace LaravelScale\Core\Database;

class SQLiteDriver extends AbstractDatabaseDriver
{
    /**
    * @param DbBindings $bindings
    * @return DbQueryRows
     */
    public function explainQuery(string $sql, array $bindings = [], ?string $connection = null): array
    {
        return $this->connection($connection)->select('EXPLAIN QUERY PLAN ' . $sql, $bindings);
    }

    /** @return DbIndexRows */
    public function getIndexes(string $table, ?string $connection = null): array
    {
        $safeTable = $this->safeIdentifier($table);
        $connectionInstance = $this->connection($connection);
        $indexes = $connectionInstance->select('PRAGMA index_list("' . $safeTable . '")');

        foreach ($indexes as $index) {
            $indexName = (string) ($index->name ?? '');
            if ($indexName === '') {
                continue;
            }

            $safeIndex = $this->safeIdentifier($indexName);
            $columns = $connectionInstance->select('PRAGMA index_info("' . $safeIndex . '")');
            $index->index_columns = array_values(array_filter(array_map(static fn ($column): string => (string) ($column->name ?? ''), $columns)));
        }

        return $indexes;
    }

    /** @return DbTableNames */
    public function getTables(?string $connection = null): array
    {
        $rows = $this->connection($connection)->select("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'");

        return array_map(static fn ($row): string => (string) $row->name, $rows);
    }

    public function getTableSize(string $table, ?string $connection = null): int
    {
        return 0;
    }

    /** @return DbStats */
    public function getStatistics(?string $connection = null): array
    {
        $database = (string) $this->connection($connection)->getDatabaseName();
        $size = ($database !== ':memory:' && is_file($database)) ? (int) filesize($database) : 0;

        return [
            'tables' => count($this->getTables($connection)),
            'database_size_bytes' => $size,
            'connection_count' => 1,
            'deadlocks' => 0,
        ];
    }

    public function supportsPartitioning(): bool
    {
        return false;
    }

    public function supportsCompression(): bool
    {
        return false;
    }
}
