<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use LaravelScale\Lifecycle\Services\ArchiveService;
use LaravelScale\Tests\TestCase;

uses(TestCase::class);

it('archives rows using uuid key strategy', function (): void {
    Schema::dropIfExists('uuid_orders_archive');
    Schema::dropIfExists('uuid_orders');

    Schema::create('uuid_orders', function ($table): void {
        $table->string('uuid')->primary();
        $table->string('reference');
        $table->timestamp('created_at')->nullable();
    });

    Schema::create('uuid_orders_archive', function ($table): void {
        $table->string('uuid')->primary();
        $table->string('reference');
        $table->timestamp('created_at')->nullable();
    });

    DB::table('uuid_orders')->insert([
        ['uuid' => 'ord-1', 'reference' => 'A-1', 'created_at' => now()->subYears(3)],
        ['uuid' => 'ord-2', 'reference' => 'A-2', 'created_at' => now()->subMonths(2)],
    ]);

    $archived = app(ArchiveService::class)->archive('uuid_orders', 'created_at', '2 years', [
        'key_columns' => ['uuid'],
        'chunk_column' => 'created_at',
        'chunk_size' => 200,
        'archive_table' => 'uuid_orders_archive',
    ]);

    expect($archived)->toBe(1)
        ->and(DB::table('uuid_orders')->count())->toBe(1)
        ->and(DB::table('uuid_orders_archive')->count())->toBe(1);
});

it('archives rows using composite key strategy', function (): void {
    Schema::dropIfExists('composite_lines_archive');
    Schema::dropIfExists('composite_lines');

    Schema::create('composite_lines', function ($table): void {
        $table->string('order_no');
        $table->integer('line_no');
        $table->string('sku');
        $table->timestamp('created_at')->nullable();
        $table->primary(['order_no', 'line_no']);
    });

    Schema::create('composite_lines_archive', function ($table): void {
        $table->string('order_no');
        $table->integer('line_no');
        $table->string('sku');
        $table->timestamp('created_at')->nullable();
        $table->primary(['order_no', 'line_no']);
    });

    DB::table('composite_lines')->insert([
        ['order_no' => 'SO-100', 'line_no' => 1, 'sku' => 'X', 'created_at' => now()->subYears(4)],
        ['order_no' => 'SO-100', 'line_no' => 2, 'sku' => 'Y', 'created_at' => now()->subYears(4)],
        ['order_no' => 'SO-200', 'line_no' => 1, 'sku' => 'Z', 'created_at' => now()->subMonths(1)],
    ]);

    $archived = app(ArchiveService::class)->archive('composite_lines', 'created_at', '2 years', [
        'key_columns' => ['order_no', 'line_no'],
        'chunk_column' => 'created_at',
        'chunk_size' => 100,
        'archive_table' => 'composite_lines_archive',
    ]);

    expect($archived)->toBe(2)
        ->and(DB::table('composite_lines')->count())->toBe(1)
        ->and(DB::table('composite_lines_archive')->count())->toBe(2);
});
