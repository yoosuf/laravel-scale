<?php

declare(strict_types=1);

namespace LaravelScale\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static array analyze()
 * @method static array health()
 * @method static array report()
 * @method static array score()
 * @method static int chunk(string $modelClass, int $size = 1000, ?\Closure $callback = null)
 * @method static \Illuminate\Support\LazyCollection cursor(string $modelClass, int $limit = 10000)
 * @method static void extendDatabaseDriver(string $key, string $driverClass)
 * @method static void registerPlugin(string $pluginClass)
 */
class Scale extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \LaravelScale\Core\ScaleManager::class;
    }
}
