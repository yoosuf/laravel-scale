<?php

declare(strict_types=1);

namespace LaravelScale\Debugbar;

use Illuminate\Support\ServiceProvider;
use LaravelScale\Core\ScaleManager;

class DebugbarServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if (! class_exists(\Barryvdh\Debugbar\Facades\Debugbar::class)) {
            return;
        }

        $report = $this->app->make(ScaleManager::class)->report();
        \Barryvdh\Debugbar\Facades\Debugbar::addMessage([
            'laravel_scale' => [
                'score' => $report['score'],
                'slow_queries' => count($report['analysis']['queries']['slow_queries'] ?? []),
                'n_plus_one' => count($report['analysis']['queries']['n_plus_one'] ?? []),
                'missing_indexes' => count($report['analysis']['indexes']['missing_indexes'] ?? []),
                'cache_recommendations' => count($report['analysis']['cache']['recommendations'] ?? []),
            ],
        ], 'Laravel Scale');
    }
}
