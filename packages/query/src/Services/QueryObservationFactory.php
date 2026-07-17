<?php

declare(strict_types=1);

namespace LaravelScale\Query\Services;

use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Str;
use LaravelScale\Query\Support\QueryFingerprint;

class QueryObservationFactory
{
    public function __construct(
        private readonly QueryFingerprint $fingerprint,
        private readonly RelationSamplingDecider $samplingDecider,
        private readonly RelationContextResolver $contextResolver
    ) {
    }

    /** @return array<string, mixed> */
    public function fromExecuted(QueryExecuted $event): array
    {
        $sqlFingerprint = $this->fingerprint->make($event->sql);
        $table = $this->extractTableName($event->sql);
        $routeUri = null;
        try {
            $routeUri = request()->route()->uri();
        } catch (\Throwable) {
            $routeUri = null;
        }
        $context = $this->samplingDecider->shouldCapture((float) $event->time)
            ? $this->contextResolver->resolve()
            : ['parent_model' => null, 'relation' => null, 'confidence' => 0.0];

        return [
            'sql' => $event->sql,
            'bindings' => $event->bindings,
            'time_ms' => $event->time,
            'connection' => $event->connectionName,
            'route' => $routeUri,
            'model' => $table !== null ? Str::studly(Str::singular($table)) : null,
            'table' => $table,
            'parent_model' => $context['parent_model'],
            'relation' => $context['relation'],
            'eloquent_context_confidence' => $context['confidence'],
            'fingerprint' => $sqlFingerprint,
            'slow_threshold_ms' => (int) config('scale.query.slow_threshold', 500),
        ];
    }

    private function extractTableName(string $sql): ?string
    {
        if (preg_match('/\bfrom\s+[`"\[]?([a-zA-Z0-9_\.]+)[`"\]]?/i', $sql, $match) !== 1) {
            return null;
        }

        $parts = explode('.', $match[1]);

        return end($parts) ?: null;
    }
}
