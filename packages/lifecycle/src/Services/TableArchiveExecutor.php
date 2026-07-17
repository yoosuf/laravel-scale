<?php

declare(strict_types=1);

namespace LaravelScale\Lifecycle\Services;

use Illuminate\Support\Facades\DB;

class TableArchiveExecutor
{
    public function __construct(private readonly ArchivedRowDeleter $rowDeleter)
    {
    }

    /**
     * @param array<int, string> $keyColumns
     */
    public function archiveRows(
        string $table,
        string $archiveTable,
        string $dateColumn,
        \DateTimeInterface $threshold,
        string $chunkColumn,
        int $chunkSize,
        array $keyColumns
    ): int {
        $archived = 0;

        DB::transaction(function () use ($table, $archiveTable, $dateColumn, $threshold, $chunkColumn, $chunkSize, $keyColumns, &$archived): void {
            $query = DB::table($table)
                ->where($dateColumn, '<', $threshold)
                ->orderBy($chunkColumn);

            $payload = [];
            $keys = [];

            foreach ($query->cursor() as $row) {
                $rowArray = (array) $row;
                $payload[] = $rowArray;

                $keyData = [];
                foreach ($keyColumns as $keyColumn) {
                    $keyData[$keyColumn] = $rowArray[$keyColumn] ?? null;
                }
                $keys[] = $keyData;

                if (count($payload) >= $chunkSize) {
                    DB::table($archiveTable)->insert($payload);
                    $archived += count($payload);
                    $this->rowDeleter->delete($table, $keyColumns, $keys);

                    $payload = [];
                    $keys = [];
                }
            }

            if ($payload !== []) {
                DB::table($archiveTable)->insert($payload);
                $archived += count($payload);
                $this->rowDeleter->delete($table, $keyColumns, $keys);
            }
        });

        return $archived;
    }
}
