<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schema;
use LaravelScale\Core\Support\DriverManager;
use LaravelScale\Tests\TestCase;

uses(TestCase::class);

it('returns statistics with deadlock metric from active database driver', function (): void {
    if (! Schema::hasTable('driver_stats_samples')) {
        Schema::create('driver_stats_samples', function ($table): void {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });
    }

    $driver = app(DriverManager::class)->resolve();
    $stats = $driver->getStatistics();

    expect($stats)
        ->toHaveKeys(['tables', 'database_size_bytes', 'connection_count', 'deadlocks'])
        ->and($stats['tables'])->toBeInt();
});
