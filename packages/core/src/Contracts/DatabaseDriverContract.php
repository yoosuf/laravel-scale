<?php

declare(strict_types=1);

namespace LaravelScale\Core\Contracts;

interface DatabaseDriverContract
{
    /**
     * @param DbBindings $bindings
     * @return DbQueryRows
     */
    public function explainQuery(string $sql, array $bindings = [], ?string $connection = null): array;

    /** @return DbIndexRows */
    public function getIndexes(string $table, ?string $connection = null): array;

    /** @return DbTableNames */
    public function getTables(?string $connection = null): array;

    public function getTableSize(string $table, ?string $connection = null): int;

    /** @return DbStats */
    public function getStatistics(?string $connection = null): array;

    public function supportsPartitioning(): bool;

    public function supportsCompression(): bool;
}
