<?php

declare(strict_types=1);

namespace LaravelScale\Lifecycle\Commands;

use Illuminate\Console\Command;
use LaravelScale\Lifecycle\Services\ArchiveService;

class ScaleArchiveCommand extends Command
{
    protected $signature = 'scale:archive {--date-column= : Override date column for all entities}';

    protected $description = 'Archive old data according to lifecycle rules.';

    public function handle(ArchiveService $service): int
    {
        $entities = (array) config('scale.lifecycle', []);
        $dateColumnOverride = $this->option('date-column');

        foreach ($entities as $table => $rules) {
            $dateColumn = is_string($dateColumnOverride) && $dateColumnOverride !== ''
                ? $dateColumnOverride
                : (string) ($rules['date_column'] ?? 'created_at');

            $rows = $service->archive(
                $table,
                $dateColumn,
                (string) ($rules['archive_after'] ?? '2 years'),
                [
                    'key_columns' => (array) ($rules['key_columns'] ?? ['id']),
                    'chunk_column' => (string) ($rules['chunk_column'] ?? ''),
                    'chunk_size' => (int) ($rules['chunk_size'] ?? 1000),
                    'archive_table' => (string) ($rules['archive_table'] ?? ''),
                ]
            );
            $this->line(sprintf('%s archived rows: %d', $table, $rows));
        }

        return self::SUCCESS;
    }
}
