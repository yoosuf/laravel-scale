<?php

declare(strict_types=1);

namespace LaravelScale\Index\Services;

class IndexExplainColumnExtractor
{
    /**
     * @param array<int, mixed> $planRows
     * @return array<int, string>
     */
    public function extract(array $planRows): array
    {
        $columns = [];
        $stopWords = [
            'select', 'from', 'where', 'and', 'or', 'using', 'index', 'scan', 'table',
            'cost', 'rows', 'width', 'filter', 'join', 'on', 'actual', 'loops',
        ];

        foreach ($planRows as $planRow) {
            $serialized = strtolower((string) json_encode($planRow));
            if ($serialized === '') {
                continue;
            }

            preg_match_all('/\b([a-z_][a-z0-9_]*)\s*(?:<=|>=|=|<|>|like|in)\s+/i', $serialized, $matches, PREG_SET_ORDER);

            foreach ($matches as $match) {
                $candidate = strtolower($match[1]);
                if (in_array($candidate, $stopWords, true)) {
                    continue;
                }

                $columns[] = $candidate;
            }
        }

        return array_values(array_unique($columns));
    }
}
