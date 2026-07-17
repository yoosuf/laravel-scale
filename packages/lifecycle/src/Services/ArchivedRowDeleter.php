<?php

declare(strict_types=1);

namespace LaravelScale\Lifecycle\Services;

use Illuminate\Support\Facades\DB;

class ArchivedRowDeleter
{
    /**
     * @param array<int, string> $keyColumns
     * @param array<int, array<string, mixed>> $keyRows
     */
    public function delete(string $table, array $keyColumns, array $keyRows): void
    {
        $validRows = array_values(array_filter($keyRows, function (array $keyRow) use ($keyColumns): bool {
            foreach ($keyColumns as $keyColumn) {
                if (! array_key_exists($keyColumn, $keyRow) || $keyRow[$keyColumn] === null) {
                    return false;
                }
            }

            return true;
        }));

        if ($validRows === []) {
            return;
        }

        DB::table($table)
            ->where(function ($outer) use ($keyColumns, $validRows): void {
                foreach ($validRows as $keyRow) {
                    $outer->orWhere(function ($inner) use ($keyColumns, $keyRow): void {
                        foreach ($keyColumns as $keyColumn) {
                            $inner->where($keyColumn, '=', $keyRow[$keyColumn]);
                        }
                    });
                }
            })
            ->delete();
    }
}
