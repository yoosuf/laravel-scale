<?php

declare(strict_types=1);

namespace LaravelScale\Query\Services;

use Illuminate\Contracts\Events\Dispatcher;
use LaravelScale\Core\Events\NPlusOneDetected;

class NPlusOneDetector
{
    public function __construct(private readonly Dispatcher $events)
    {
    }

    /**
     * @param array<string, array<int, array<string, mixed>>> $grouped
     * @param array<string, array<int, array<string, mixed>>> $relationGrouped
     * @return array<int, array<string, mixed>>
     */
    public function detect(array $grouped, array $relationGrouped, bool $enabled): array
    {
        if (! $enabled) {
            return [];
        }

        $nPlusOne = [];

        foreach ($relationGrouped as $relationKey => $instances) {
            $count = count($instances);
            if ($count < 5) {
                continue;
            }

            $bindingFingerprints = array_map(
                static fn (array $row): string => md5((string) json_encode($row['bindings'] ?? [])),
                $instances
            );
            $uniqueBindings = count(array_unique($bindingFingerprints));

            if ($uniqueBindings < 5) {
                continue;
            }

            $expected = 2;
            $connection = (string) ($instances[0]['connection'] ?? 'default');

            $this->events->dispatch(new NPlusOneDetected($relationKey, $count, $expected, $connection));
            $nPlusOne[] = [
                'fingerprint' => $relationKey,
                'actual_queries' => $count,
                'expected_queries' => $expected,
                'message' => 'Detected N+1 problem on Eloquent relationship access.',
                'recommendation' => 'Use with() or loadMissing() for the relation before iteration.',
                'confidence' => 'high',
            ];
        }

        foreach ($grouped as $fingerprint => $instances) {
            $count = count($instances);
            if ($count < 15 || ! str_contains($fingerprint, 'where') || ! str_contains($fingerprint, 'select')) {
                continue;
            }

            $expected = 2;
            $this->events->dispatch(new NPlusOneDetected($fingerprint, $count, $expected, (string) ($instances[0]['connection'] ?? 'default')));
            $nPlusOne[] = [
                'fingerprint' => $fingerprint,
                'actual_queries' => $count,
                'expected_queries' => $expected,
                'message' => 'Detected N+1 problem.',
                'recommendation' => 'Eager load relationships or prefetch related models in bulk.',
                'confidence' => 'medium',
            ];
        }

        return $nPlusOne;
    }
}
