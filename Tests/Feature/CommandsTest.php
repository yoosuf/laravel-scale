<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Artisan;
use LaravelScale\Tests\TestCase;

uses(TestCase::class);

it('runs doctor command', function (): void {
    $exitCode = Artisan::call('scale:doctor');

    expect($exitCode)->toBe(0);
});

it('shows database report payload', function (): void {
    Schema::create('orders', function ($table): void {
        $table->id();
        $table->string('number');
        $table->timestamps();
    });

    Artisan::call('scale:database');
    $output = Artisan::output();

    expect($output)->toContain('connection_count')
        ->toContain('database_size_bytes');
});
