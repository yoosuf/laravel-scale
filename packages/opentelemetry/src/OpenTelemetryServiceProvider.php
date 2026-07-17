<?php

declare(strict_types=1);

namespace LaravelScale\OpenTelemetry;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\ServiceProvider;
use LaravelScale\Core\Events\SlowQueryDetected;

class OpenTelemetryServiceProvider extends ServiceProvider
{
    public function boot(Dispatcher $events): void
    {
        $events->listen(SlowQueryDetected::class, static function (SlowQueryDetected $event): void {
            // Hook point for OpenTelemetry meter/tracer exporters.
            logger()->debug('Laravel Scale telemetry event', [
                'type' => 'slow_query',
                'sql' => $event->sql,
                'time_ms' => $event->timeMs,
            ]);
        });
    }
}
