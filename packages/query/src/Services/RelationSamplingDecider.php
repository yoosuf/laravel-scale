<?php

declare(strict_types=1);

namespace LaravelScale\Query\Services;

class RelationSamplingDecider
{
    public function shouldCapture(float $queryTimeMs): bool
    {
        if (! (bool) config('scale.enabled', true)) {
            return false;
        }

        if (! (bool) config('scale.query.relation_sampling.enabled', true)) {
            return false;
        }

        if ((bool) config('scale.query.relation_sampling.slow_only', false)) {
            $slowThreshold = (float) config('scale.query.slow_threshold', 500);
            return $queryTimeMs >= $slowThreshold;
        }

        $rate = (int) config('scale.query.relation_sampling.rate', 20);
        $rate = max(0, min(100, $rate));

        if ($rate === 100) {
            return true;
        }

        if ($rate === 0) {
            return false;
        }

        return random_int(1, 100) <= $rate;
    }
}
