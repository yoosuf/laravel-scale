<?php

declare(strict_types=1);

namespace LaravelScale\Telescope;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;
use LaravelScale\Core\Events\SlowQueryDetected;

class TelescopeServiceProvider extends ServiceProvider
{
    public function boot(Dispatcher $events): void
    {
        $events->listen(SlowQueryDetected::class, static function (SlowQueryDetected $event): void {
            Log::channel((string) config('logging.default'))->warning('Laravel Scale slow query detected', [
                'sql' => $event->sql,
                'time_ms' => $event->timeMs,
                'connection' => $event->connection,
                'fingerprint' => $event->fingerprint,
            ]);
        });
    }
}
