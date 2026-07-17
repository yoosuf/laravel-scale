<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use LaravelScale\Core\Events\ArchiveCompleted;
use LaravelScale\Lifecycle\Services\ArchivedRowDeleter;
use LaravelScale\Lifecycle\Services\ArchiveOptionsResolver;
use LaravelScale\Lifecycle\Services\ArchiveService;
use LaravelScale\Lifecycle\Services\TableArchiveExecutor;
use LaravelScale\Tests\TestCase;

uses(TestCase::class);

it('resolves archive options with defaults and overrides', function (): void {
    $resolver = new ArchiveOptionsResolver();

    $defaults = $resolver->resolve('orders', 'created_at', []);
    expect($defaults['archive_table'])->toBe('orders_archive')
        ->and($defaults['key_columns'])->toBe(['id'])
        ->and($defaults['chunk_column'])->toBe('id')
        ->and($defaults['chunk_size'])->toBe(1000);

    $overrides = $resolver->resolve('orders', 'created_at', [
        'archive_table' => 'orders_hist',
        'key_columns' => ['uuid'],
        'chunk_column' => 'created_at',
        'chunk_size' => 20,
    ]);

    expect($overrides['archive_table'])->toBe('orders_hist')
        ->and($overrides['key_columns'])->toBe(['uuid'])
        ->and($overrides['chunk_column'])->toBe('created_at')
        ->and($overrides['chunk_size'])->toBe(100);
});

it('deletes archived rows using composite keys only', function (): void {
    Schema::dropIfExists('lifecycle_delete_lines');
    Schema::create('lifecycle_delete_lines', function ($table): void {
        $table->string('order_no');
        $table->integer('line_no');
        $table->string('sku');
    });

    DB::table('lifecycle_delete_lines')->insert([
        ['order_no' => 'SO-1', 'line_no' => 1, 'sku' => 'A'],
        ['order_no' => 'SO-1', 'line_no' => 2, 'sku' => 'B'],
        ['order_no' => 'SO-2', 'line_no' => 1, 'sku' => 'C'],
    ]);

    (new ArchivedRowDeleter())->delete('lifecycle_delete_lines', ['order_no', 'line_no'], [
        ['order_no' => 'SO-1', 'line_no' => 1],
        ['order_no' => 'SO-2', 'line_no' => null],
    ]);

    $remaining = DB::table('lifecycle_delete_lines')->orderBy('order_no')->orderBy('line_no')->get()->all();

    expect(count($remaining))->toBe(2)
        ->and((array) $remaining[0])->toMatchArray(['order_no' => 'SO-1', 'line_no' => 2, 'sku' => 'B'])
        ->and((array) $remaining[1])->toMatchArray(['order_no' => 'SO-2', 'line_no' => 1, 'sku' => 'C']);
});

it('archives rows in chunks and removes source rows', function (): void {
    Schema::dropIfExists('lifecycle_orders_archive');
    Schema::dropIfExists('lifecycle_orders');

    Schema::create('lifecycle_orders', function ($table): void {
        $table->integer('id');
        $table->string('ref');
        $table->timestamp('created_at')->nullable();
    });

    Schema::create('lifecycle_orders_archive', function ($table): void {
        $table->integer('id');
        $table->string('ref');
        $table->timestamp('created_at')->nullable();
    });

    DB::table('lifecycle_orders')->insert([
        ['id' => 1, 'ref' => 'A', 'created_at' => now()->subYears(3)],
        ['id' => 2, 'ref' => 'B', 'created_at' => now()->subYears(3)],
        ['id' => 3, 'ref' => 'C', 'created_at' => now()->subMonths(1)],
    ]);

    $archived = (new TableArchiveExecutor(new ArchivedRowDeleter()))->archiveRows(
        'lifecycle_orders',
        'lifecycle_orders_archive',
        'created_at',
        now()->subYears(2),
        'id',
        1,
        ['id']
    );

    expect($archived)->toBe(2)
        ->and(DB::table('lifecycle_orders')->count())->toBe(1)
        ->and(DB::table('lifecycle_orders_archive')->count())->toBe(2);
});

it('archive service orchestrates executor and dispatches archive completed event', function (): void {
    Schema::dropIfExists('lifecycle_invoices_archive');
    Schema::dropIfExists('lifecycle_invoices');

    Schema::create('lifecycle_invoices', function ($table): void {
        $table->integer('id');
        $table->timestamp('created_at')->nullable();
    });

    Schema::create('lifecycle_invoices_archive', function ($table): void {
        $table->integer('id');
        $table->timestamp('created_at')->nullable();
    });

    DB::table('lifecycle_invoices')->insert([
        ['id' => 11, 'created_at' => now()->subYears(3)],
        ['id' => 12, 'created_at' => now()->subMonths(2)],
    ]);

    $events = 0;
    app('events')->listen(ArchiveCompleted::class, function () use (&$events): void {
        $events++;
    });

    $service = app(ArchiveService::class);
    $archived = $service->archive('lifecycle_invoices', 'created_at', '2 years', [
        'archive_table' => 'lifecycle_invoices_archive',
        'key_columns' => ['id'],
        'chunk_column' => 'id',
        'chunk_size' => 100,
    ]);

    expect($archived)->toBe(1)
        ->and($events)->toBe(1)
        ->and(DB::table('lifecycle_invoices')->count())->toBe(1)
        ->and(DB::table('lifecycle_invoices_archive')->count())->toBe(1);
});
