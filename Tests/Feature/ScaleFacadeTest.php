<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schema;
use LaravelScale\Facades\Scale;
use LaravelScale\Tests\TestCase;

uses(TestCase::class);

it('returns a score array', function (): void {
    Schema::create('users', function ($table): void {
        $table->id();
        $table->string('name');
        $table->timestamps();
    });

    $score = Scale::score();

    expect($score)->toHaveKeys(['database', 'queries', 'memory', 'cache', 'total']);
});
