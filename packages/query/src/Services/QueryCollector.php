<?php

declare(strict_types=1);

namespace LaravelScale\Query\Services;

class QueryCollector
{
    /** @var array<int, array<string, mixed>> */
    private array $queries = [];

    /** @var array<int, array<string, mixed>> */
    private array $failures = [];

    private int $deadlocks = 0;

    /** @param array<string, mixed> $query */
    public function push(array $query): void
    {
        $this->queries[] = $query;

        if (count($this->queries) > 5000) {
            array_shift($this->queries);
        }
    }

    /** @return array<int, array<string, mixed>> */
    public function all(): array
    {
        return $this->queries;
    }

    public function clear(): void
    {
        $this->queries = [];
        $this->failures = [];
        $this->deadlocks = 0;
    }

    public function recordFailure(string $message, ?string $sql = null): void
    {
        $this->failures[] = [
            'message' => $message,
            'sql' => $sql,
            'recorded_at' => now()->toIso8601String(),
        ];

        if (count($this->failures) > 1000) {
            array_shift($this->failures);
        }
    }

    public function recordDeadlock(string $message): void
    {
        $this->deadlocks++;
        $this->recordFailure($message);
    }

    /** @return array<int, array<string, mixed>> */
    public function failures(): array
    {
        return $this->failures;
    }

    public function failureCount(): int
    {
        return count($this->failures);
    }

    public function deadlockCount(): int
    {
        return $this->deadlocks;
    }
}
