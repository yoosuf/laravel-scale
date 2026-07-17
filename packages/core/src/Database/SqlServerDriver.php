<?php

declare(strict_types=1);

namespace LaravelScale\Core\Database;

class SqlServerDriver extends AbstractDatabaseDriver
{
    /**
    * @param DbBindings $bindings
    * @return DbQueryRows
     */
    public function explainQuery(string $sql, array $bindings = [], ?string $connection = null): array
    {
        $this->connection($connection)->statement('SET SHOWPLAN_ALL ON');
        $plan = $this->connection($connection)->select($sql, $bindings);
        $this->connection($connection)->statement('SET SHOWPLAN_ALL OFF');

        return $plan;
    }

    /** @return DbIndexRows */
    public function getIndexes(string $table, ?string $connection = null): array
    {
        return $this->connection($connection)->select('SELECT name FROM sys.indexes WHERE object_id = OBJECT_ID(?)', [$table]);
    }

    /** @return DbTableNames */
    public function getTables(?string $connection = null): array
    {
        $rows = $this->connection($connection)->select("SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_TYPE = 'BASE TABLE'");

        return array_map(static fn ($row): string => (string) $row->TABLE_NAME, $rows);
    }

    public function getTableSize(string $table, ?string $connection = null): int
    {
        return $this->scalar('SELECT COALESCE(SUM(a.total_pages) * 8 * 1024, 0) FROM sys.tables t JOIN sys.indexes i ON t.object_id=i.object_id JOIN sys.partitions p ON i.object_id=p.object_id AND i.index_id=p.index_id JOIN sys.allocation_units a ON p.partition_id=a.container_id WHERE t.name = ?', [$table], $connection);
    }

    /** @return DbStats */
    public function getStatistics(?string $connection = null): array
    {
        $databaseSize = $this->scalar('SELECT COALESCE(SUM(size) * 8 * 1024, 0) FROM sys.master_files WHERE database_id = DB_ID()', [], $connection);
        $connectionCount = $this->scalar('SELECT COUNT(*) FROM sys.dm_exec_sessions WHERE database_id = DB_ID()', [], $connection);
        $deadlocks = 0;

        try {
            $deadlocks = $this->scalar("SELECT COALESCE(MAX(cntr_value), 0) FROM sys.dm_os_performance_counters WHERE counter_name = 'Number of Deadlocks/sec'", [], $connection);
        } catch (\Throwable) {
            $deadlocks = 0;
        }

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
        return true;
    }
}
