<?php

declare(strict_types=1);

namespace LaravelScale\Core\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use LaravelScale\Core\ScaleManager;

class GenerateScaleReportJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(public readonly ?string $connection = null)
    {
    }

    public function handle(ScaleManager $scale): void
    {
        $scale->report();
    }
}
