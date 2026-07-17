<?php

declare(strict_types=1);

namespace LaravelScale\Core\Contracts;

interface HealthCheckContract
{
    public function key(): string;

    public function check(): int;
}
