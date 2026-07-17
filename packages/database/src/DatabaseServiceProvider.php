<?php

declare(strict_types=1);

namespace LaravelScale\Database;

use Illuminate\Support\ServiceProvider;
use LaravelScale\Database\Services\DataProcessingService;

class DatabaseServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(DataProcessingService::class);
    }
}
