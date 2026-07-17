<?php

declare(strict_types=1);

namespace LaravelScale\Core\Commands;

use Illuminate\Console\Command;
use LaravelScale\Core\ScaleManager;

class ScaleHealthCommand extends Command
{
    protected $signature = 'scale:health';

    protected $description = 'Show aggregate health score and module health.';

    public function handle(ScaleManager $scale): int
    {
        $health = $scale->health();
        $score = $scale->score();

        $this->line('Database Health');
        $this->line($score['total'] . '/100');
        $this->newLine();

        $this->line('Queries');
        $this->line((string) ($health['queries'] ?? 0));
        $this->newLine();

        $this->line('Indexes');
        $this->line((string) ($health['indexes'] ?? 0));
        $this->newLine();

        $this->line('Storage');
        $this->line((string) ($health['storage'] ?? 0));

        return self::SUCCESS;
    }
}
