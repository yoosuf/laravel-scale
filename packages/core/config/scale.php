<?php

declare(strict_types=1);

return [
    'enabled' => env('SCALE_ENABLED', true),
    'driver' => env('SCALE_DRIVER', 'auto'),
    'monitoring' => [
        'enabled' => true,
        'sampling' => 10,
    ],
    'query' => [
        'slow_threshold' => 500,
        'relation_sampling' => [
            'enabled' => env('SCALE_QUERY_RELATION_SAMPLING_ENABLED', env('SCALE_ENABLED', true)),
            'rate' => 20,
            'slow_only' => false,
        ],
    ],
    'index' => [
        'explain_sampling_rate' => 25,
    ],
    'storage' => [
        'enabled' => true,
    ],
    'score' => [
        'weights' => [
            'database' => 0.35,
            'queries' => 0.35,
            'memory' => 0.15,
            'cache' => 0.15,
        ],
    ],
    'lifecycle' => [
        'orders' => [
            'archive_after' => '2 years',
            'delete_after' => '10 years',
            'date_column' => 'created_at',
            'key_columns' => ['id'],
            'chunk_column' => 'id',
            'chunk_size' => 1000,
            'archive_table' => 'orders_archive',
        ],
    ],
];
