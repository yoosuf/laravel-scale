<?php

declare(strict_types=1);

namespace LaravelScale\Query;

use Illuminate\Database\QueryException;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use LaravelScale\Query\Services\DuplicateQueryDetector;
use LaravelScale\Query\Services\NPlusOneDetector;
use LaravelScale\Query\Services\QueryCollector;
use LaravelScale\Query\Services\QueryObservationFactory;
use LaravelScale\Query\Services\RelationContextResolver;
use LaravelScale\Query\Services\RelationSamplingDecider;
use LaravelScale\Query\Support\QueryFingerprint;

class QueryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(QueryFingerprint::class);
        $this->app->singleton(RelationContextResolver::class);
        $this->app->singleton(RelationSamplingDecider::class);
        $this->app->singleton(QueryObservationFactory::class);
        $this->app->singleton(DuplicateQueryDetector::class);
        $this->app->singleton(NPlusOneDetector::class);
        $this->app->singleton(QueryCollector::class);
        $this->app->singleton(QueryAnalyzer::class);
        $this->app->tag([QueryAnalyzer::class], 'scale.analyzers');
    }

    public function boot(): void
    {
        $this->app['events']->listen(QueryExecuted::class, function (QueryExecuted $event): void {
            $observation = $this->app->make(QueryObservationFactory::class)->fromExecuted($event);
            $this->app->make(QueryCollector::class)->push($observation);
        });

        $this->app['events']->listen(MessageLogged::class, function (MessageLogged $event): void {
            $collector = $this->app->make(QueryCollector::class);
            $message = Str::lower((string) $event->message);
            $exception = $event->context['exception'] ?? null;

            if ($exception instanceof QueryException) {
                $collector->recordFailure($exception->getMessage(), $exception->getSql());
            }

            if (str_contains($message, 'deadlock') || str_contains($message, 'serialization failure')) {
                $collector->recordDeadlock((string) $event->message);
            }
        });
    }
}
