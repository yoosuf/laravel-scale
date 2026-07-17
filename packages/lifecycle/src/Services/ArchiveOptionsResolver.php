<?php

declare(strict_types=1);

namespace LaravelScale\Lifecycle\Services;

class ArchiveOptionsResolver
{
    /**
     * @param array<string, mixed> $options
     * @return array{archive_table: string, key_columns: array<int, string>, chunk_column: string, chunk_size: int}
     */
    public function resolve(string $table, string $dateColumn, array $options): array
    {
        $archiveTable = (string) ($options['archive_table'] ?? ($table . '_archive'));
        $keyColumns = array_values(array_filter((array) ($options['key_columns'] ?? ['id']), static fn ($key): bool => is_string($key) && $key !== ''));
        $chunkColumn = (string) ($options['chunk_column'] ?? '');
        $chunkSize = max(100, (int) ($options['chunk_size'] ?? 1000));

        if ($chunkColumn === '') {
            $chunkColumn = $keyColumns[0] ?? $dateColumn;
        }

        return [
            'archive_table' => $archiveTable,
            'key_columns' => $keyColumns,
            'chunk_column' => $chunkColumn,
            'chunk_size' => $chunkSize,
        ];
    }
}
