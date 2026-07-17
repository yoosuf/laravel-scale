<?php

declare(strict_types=1);

namespace LaravelScale\Database\Services;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\LazyCollection;
use LaravelScale\Core\ScaleManager;

class DataProcessingService
{
    public function __construct(private readonly ScaleManager $scale)
    {
    }

    public function chunk(string $modelClass, int $size = 1000, ?Closure $callback = null): int
    {
        return $this->scale->chunk($modelClass, $size, $callback);
    }

    /** @return LazyCollection<int, Model> */
    public function cursor(string $modelClass, int $limit = 10000): LazyCollection
    {
        return $this->scale->cursor($modelClass, $limit);
    }
}
