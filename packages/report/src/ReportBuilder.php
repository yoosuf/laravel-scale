<?php

declare(strict_types=1);

namespace LaravelScale\Report;

use LaravelScale\Core\ScaleManager;

class ReportBuilder
{
    public function __construct(private readonly ScaleManager $scale)
    {
    }

    /** @return array{generated_at: string, payload: array<string, mixed>} */
    public function make(): array
    {
        return [
            'generated_at' => now()->toIso8601String(),
            'payload' => $this->scale->report(),
        ];
    }
}
