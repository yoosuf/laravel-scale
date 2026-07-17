<?php

declare(strict_types=1);

namespace LaravelScale\Report;

use Illuminate\Support\ServiceProvider;

class ReportServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ReportBuilder::class);
    }
}
