<?php

declare(strict_types=1);

namespace LaravelScale\Lifecycle\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CleanupService
{
    public function cleanup(string $table, string $dateColumn, string $deleteAfter): int
    {
        if (! Schema::hasTable($table)) {
            return 0;
        }

        $threshold = now()->sub($deleteAfter);

        return DB::table($table)
            ->where($dateColumn, '<', $threshold)
            ->delete();
    }
}
