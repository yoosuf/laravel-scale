<?php

declare(strict_types=1);

namespace LaravelScale\Cache;

use Illuminate\Support\ServiceProvider;
use LaravelScale\Cache\Analyzers\CacheAnalyzer;

class CacheServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(CacheAnalyzer::class);
        $this->app->tag([CacheAnalyzer::class], 'scale.analyzers');
    }
}
