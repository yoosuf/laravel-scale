<?php

declare(strict_types=1);

namespace LaravelScale\Core\Contracts;

interface AnalyzerContract
{
    public function key(): string;

    /** @return array<string, mixed> */
    public function analyze(): array;
}
