<?php

declare(strict_types=1);

use LaravelScale\Query\Support\QueryFingerprint;

require __DIR__ . '/../vendor/autoload.php';

$fingerprint = new QueryFingerprint();
$iterations = 100000;
$start = microtime(true);

for ($i = 0; $i < $iterations; $i++) {
    $fingerprint->make('SELECT * FROM users WHERE id = ' . $i . ' AND email = \'john@example.com\'');
}

$elapsed = microtime(true) - $start;
echo 'Iterations: ' . $iterations . PHP_EOL;
echo 'Elapsed: ' . round($elapsed, 4) . 's' . PHP_EOL;
echo 'Per op: ' . round(($elapsed / $iterations) * 1000000, 2) . 'us' . PHP_EOL;
