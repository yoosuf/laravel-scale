<?php

declare(strict_types=1);

namespace LaravelScale\Core\Commands;

use Illuminate\Console\Command;
use LaravelScale\Core\ScaleManager;

class ScaleQueriesCommand extends Command
{
    protected $signature = 'scale:queries';

    protected $description = 'Show query analysis and anti-patterns.';

    public function handle(ScaleManager $scale): int
    {
        $analysis = $scale->analyze();

        $this->line(json_encode($analysis['queries'] ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) ?: '{}');

        return self::SUCCESS;
    }
}
