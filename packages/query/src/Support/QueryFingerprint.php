<?php

declare(strict_types=1);

namespace LaravelScale\Query\Support;

class QueryFingerprint
{
    public function make(string $sql): string
    {
        $normalized = preg_replace('/\s+/', ' ', trim($sql)) ?? $sql;
        $normalized = preg_replace('/\b\d+\b/', '?', $normalized) ?? $normalized;
        $normalized = preg_replace('/\'(?:\'\'|[^\'])*\'/', '?', $normalized) ?? $normalized;

        return strtolower($normalized);
    }
}
