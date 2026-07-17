<?php

declare(strict_types=1);

namespace LaravelScale\Index\Services;

class IndexMetadataParser
{
    /**
     * @param object $index
     * @return array<int, string>
     */
    public function extractColumns(object $index): array
    {
        if (isset($index->index_columns) && is_array($index->index_columns)) {
            return array_values(array_filter(array_map(static fn ($column): string => strtolower((string) $column), $index->index_columns)));
        }

        if (isset($index->Column_name) && is_string($index->Column_name)) {
            return [strtolower($index->Column_name)];
        }

        if (isset($index->indexdef) && is_string($index->indexdef)) {
            if (preg_match('/\(([^\)]+)\)/', $index->indexdef, $match) === 1) {
                $columns = array_map(
                    static fn (string $column): string => strtolower(trim($column, " \t\n\r\0\x0B\"`")),
                    explode(',', $match[1])
                );

                return array_values(array_filter($columns));
            }
        }

        return [];
    }

    public function normalizeDefinition(object $index): string
    {
        return strtolower(trim((string) ($index->indexdef ?? $index->Index_type ?? $index->name ?? json_encode($index))));
    }

    public function normalizeName(object $index, int $fallbackIndex): string
    {
        return strtolower((string) ($index->name ?? $index->indexname ?? $index->Key_name ?? 'index_' . $fallbackIndex));
    }
}
