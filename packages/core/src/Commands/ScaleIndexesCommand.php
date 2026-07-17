<?php

declare(strict_types=1);

namespace LaravelScale\Core\Commands;

use Illuminate\Console\Command;
use LaravelScale\Core\ScaleManager;

class ScaleIndexesCommand extends Command
{
    protected $signature = 'scale:indexes';

    protected $description = 'Show index recommendations and index health insights.';

    public function handle(ScaleManager $scale): int
    {
        $analysis = $scale->analyze();

        $this->line(json_encode($analysis['indexes'] ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) ?: '{}');

        return self::SUCCESS;
    }
}
