<?php

declare(strict_types=1);

namespace LaravelScale\Core\Database;

class MySqlDriver extends AbstractDatabaseDriver
{
    /**
    * @param DbBindings $bindings
    * @return DbQueryRows
     */
    public function explainQuery(string $sql, array $bindings = [], ?string $connection = null): array
    {
        return $this->connection($connection)->select('EXPLAIN ' . $sql, $bindings);
    }

    /** @return DbIndexRows */
    public function getIndexes(string $table, ?string $connection = null): array
    {
        $safeTable = $this->safeIdentifier($table);

        return $this->connection($connection)->select('SHOW INDEX FROM `' . str_replace('`', '', $safeTable) . '`');
    }

    /** @return DbTableNames */
    public function getTables(?string $connection = null): array
    {
        $rows = $this->connection($connection)->select('SHOW TABLES');

        return array_map(static fn ($row): string => (string) array_values((array) $row)[0], $rows);
    }

    public function getTableSize(string $table, ?string $connection = null): int
    {
        return $this->scalar(
            'SELECT COALESCE(data_length + index_length, 0) AS size_bytes FROM information_schema.tables WHERE table_name = ? AND table_schema = DATABASE()',
            [$table],
            $connection
        );
    }

    /** @return DbStats */
    public function getStatistics(?string $connection = null): array
    {
        $databaseSize = $this->scalar(
            'SELECT COALESCE(SUM(data_length + index_length), 0) FROM information_schema.tables WHERE table_schema = DATABASE()',
            [],
            $connection
        );

        $connectionCount = 0;
        $deadlocks = 0;
        $lockWaitTimeouts = 0;

        try {
            $connectionCount = $this->scalar('SELECT @@threads_connected', [], $connection);
        } catch (\Throwable) {
            $connectionCount = 0;
        }

        try {
            $deadlocks = $this->scalar("SELECT COALESCE(MAX(CASE WHEN VARIABLE_NAME = 'Innodb_deadlocks' THEN VARIABLE_VALUE END), 0) FROM performance_schema.global_status WHERE VARIABLE_NAME IN ('Innodb_deadlocks')", [], $connection);
        } catch (\Throwable) {
            $deadlocks = 0;
        }

        try {
            $lockWaitTimeouts = $this->scalar("SELECT COALESCE(MAX(CASE WHEN VARIABLE_NAME = 'Innodb_row_lock_time' THEN VARIABLE_VALUE END), 0) FROM performance_schema.global_status WHERE VARIABLE_NAME IN ('Innodb_row_lock_time')", [], $connection);
        } catch (\Throwable) {
            $lockWaitTimeouts = 0;
        }

        return [
            'tables' => count($this->getTables($connection)),
            'database_size_bytes' => $databaseSize,
            'connection_count' => $connectionCount,
            'deadlocks' => $deadlocks,
            'lock_wait_time_ms' => $lockWaitTimeouts,
        ];
    }

    public function supportsPartitioning(): bool
    {
        return true;
    }

    public function supportsCompression(): bool
    {
        return true;
    }
}
