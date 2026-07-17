<?php

declare(strict_types=1);

namespace LaravelScale\Lifecycle\Commands;

use Illuminate\Console\Command;
use LaravelScale\Lifecycle\Services\CleanupService;

class ScaleCleanupCommand extends Command
{
    protected $signature = 'scale:cleanup {--date-column= : Override date column for all entities}';

    protected $description = 'Delete data that passed configured retention windows.';

    public function handle(CleanupService $service): int
    {
        $entities = (array) config('scale.lifecycle', []);
        $dateColumnOverride = $this->option('date-column');

        foreach ($entities as $table => $rules) {
            $dateColumn = is_string($dateColumnOverride) && $dateColumnOverride !== ''
                ? $dateColumnOverride
                : (string) ($rules['date_column'] ?? 'created_at');

            $rows = $service->cleanup($table, $dateColumn, (string) ($rules['delete_after'] ?? '10 years'));
            $this->line(sprintf('%s deleted rows: %d', $table, $rows));
        }

        return self::SUCCESS;
    }
}
