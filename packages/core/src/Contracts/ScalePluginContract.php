<?php

declare(strict_types=1);

namespace LaravelScale\Core\Contracts;

use Illuminate\Contracts\Container\Container;

interface ScalePluginContract
{
    public function register(Container $container): void;

    public function boot(Container $container): void;
}
