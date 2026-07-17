<?php

declare(strict_types=1);

use LaravelScale\Query\Support\QueryFingerprint;

it('normalizes queries into stable fingerprints', function (): void {
    $f = new QueryFingerprint();

    $first = $f->make('SELECT * FROM users WHERE id = 1');
    $second = $f->make('SELECT * FROM users WHERE id = 2');

    expect($first)->toBe($second)
        ->and($first)->toContain('id = ?');
});
