<?php

declare(strict_types=1);

namespace LaravelScale\Pulse;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\ServiceProvider;
use LaravelScale\Core\Events\HealthScoreChanged;

class PulseServiceProvider extends ServiceProvider
{
    public function boot(Dispatcher $events): void
    {
        $events->listen(HealthScoreChanged::class, static function (HealthScoreChanged $event): void {
            logger()->info('Laravel Scale health score changed', [
                'previous' => $event->previous,
                'current' => $event->current,
            ]);
        });
    }
}
