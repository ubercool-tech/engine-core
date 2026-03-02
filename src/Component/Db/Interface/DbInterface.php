<?php

namespace Engine\Component\Db\Interface;

interface DbInterface
{
    public function select(
        string $destinationName,
        array $condition,
        ?array $fields = null,
        ?array $sort = null,
        ?int $limit = null,
        array|string|null $additionalParams = null,
    ): ?array;

    /**
     * @param string $sourceName
     * @param array $values
     * @param array|string|null $additionalParams
     *
     * @return int|string
     */
    public function insert(
        string $sourceName,
        array $values,
        array|string|null $additionalParams = null,
    ): int|string;
    /**
     * @param string $destinationName
     * @param array $values
     * @param array|null $condition
     * @param array|string|null $additionalParams
     * @param bool|null $trackChange
     *
     * @return bool|int
     */
    public function update(
        string $destinationName,
        array $values,
        ?array $condition,
        array|string|null $additionalParams = null,
        ?bool $trackChange = true
    ): bool|int;

    /**
     * @param string $destinationName
     * @param array $condition
     * @param array|string|null $additionalParams
     *
     * @return bool
     */
    public function exists(
        string $destinationName,
        array $condition,
        array|string|null $additionalParams = null,
    ): bool;

    /**
     * @param string $destinationName
     * @param array $condition
     * @param array|string|null $additionalParams
     *
     * @return int
     */
    public function count(
        string $destinationName,
        array $condition,
        array|string|null $additionalParams = null,
    ): int;

    /**
     * @return void
     */
    public function beginTransaction(): void;

    /**
     * @return void
     */
    public function commitTransaction(): void;

    /**
     * @return void
     */
    public function rollbackTransaction(): void;
}
