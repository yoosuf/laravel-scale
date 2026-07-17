<?php

declare(strict_types=1);

namespace LaravelScale\Core\Commands;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use LaravelScale\Core\ScaleManager;

class ScaleReportCommand extends Command
{
    protected $signature = 'scale:report {--format=json : json|html} {--path= : output path}';

    protected $description = 'Generate Laravel Scale report as JSON or HTML.';

    public function handle(ScaleManager $scale, Filesystem $files): int
    {
        $report = $scale->report();
        $format = (string) $this->option('format');
        $path = (string) ($this->option('path') ?: base_path('storage/app/scale-report.' . $format));

        if ($format === 'html') {
            $payload = '<html><body><h1>Laravel Scale Report</h1><pre>' . htmlspecialchars((string) json_encode($report, JSON_PRETTY_PRINT), ENT_QUOTES) . '</pre></body></html>';
        } else {
            $payload = (string) json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        }

        $files->put($path, $payload);
        $this->info('Report written to ' . $path);

        return self::SUCCESS;
    }
}
