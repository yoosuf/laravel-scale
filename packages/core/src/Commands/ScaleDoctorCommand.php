<?php

declare(strict_types=1);

namespace LaravelScale\Core\Commands;

use Illuminate\Console\Command;
use LaravelScale\Core\ScaleManager;

class ScaleDoctorCommand extends Command
{
    protected $signature = 'scale:doctor';

    protected $description = 'Run a complete Laravel Scale analysis for the application.';

    public function handle(ScaleManager $scale): int
    {
        $this->line('Laravel Scale Doctor');
        $this->newLine();

        $report = $scale->report();

        $this->info('Score: ' . $report['score']['total'] . '/100');
        $this->line(json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) ?: '{}');

        return self::SUCCESS;
    }
}
