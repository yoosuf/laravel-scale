<?php

declare(strict_types=1);

namespace LaravelScale\Core\Commands;

use Illuminate\Console\Command;
use LaravelScale\Core\ScaleManager;

class ScaleDatabaseCommand extends Command
{
    protected $signature = 'scale:database';

    protected $description = 'Show database-level report.';

    public function handle(ScaleManager $scale): int
    {
        $analysis = $scale->analyze();

        $this->line(json_encode($analysis['database'] ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) ?: '{}');

        return self::SUCCESS;
    }
}
