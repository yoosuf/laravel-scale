<?php

declare(strict_types=1);

namespace LaravelScale\Lifecycle\Services;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\Schema;
use LaravelScale\Core\Events\ArchiveCompleted;

class ArchiveService
{
    public function __construct(
        private readonly Dispatcher $events,
        private readonly ArchiveOptionsResolver $optionsResolver,
        private readonly TableArchiveExecutor $archiveExecutor
    ) {
    }

    /**
     * @param array<string, mixed> $options
     */
    public function archive(string $table, string $dateColumn, string $archiveAfter, array $options = []): int
    {
        $threshold = now()->sub($archiveAfter);
        $resolved = $this->optionsResolver->resolve($table, $dateColumn, $options);
        $archiveTable = $resolved['archive_table'];
        $keyColumns = $resolved['key_columns'];
        $chunkColumn = $resolved['chunk_column'];
        $chunkSize = $resolved['chunk_size'];

        if (! Schema::hasTable($table) || ! Schema::hasTable($archiveTable)) {
            return 0;
        }

        $archived = $this->archiveExecutor->archiveRows(
            $table,
            $archiveTable,
            $dateColumn,
            $threshold,
            $chunkColumn,
            $chunkSize,
            $keyColumns
        );

        $this->events->dispatch(new ArchiveCompleted($table, $archived));

        return $archived;
    }
}
