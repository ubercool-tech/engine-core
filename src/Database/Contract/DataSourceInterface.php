<?php

namespace Engine\Database\Contract;

use Engine\Database\Exception\CoreDatabaseException;

/**
 * @phpstan-type ConditionOperator array{operator: string, value: mixed, function?: string}
 * @phpstan-type ConditionMap array<string, mixed|list<mixed>|ConditionOperator>
 * @phpstan-type FieldList list<string>
 * @phpstan-type SortMap array<string, string|int>
 * @phpstan-type AdditionalParams array<string, mixed>|string|null
 * @phpstan-type IndexKeys array<string, string|int>|list<string>
 * @phpstan-type IndexOptions array{name?: string, unique?: bool}
 *
 * @psalm-type ConditionOperator = array{operator: string, value: mixed, function?: string}
 * @psalm-type ConditionMap = array<string, mixed|list<mixed>|ConditionOperator>
 * @psalm-type FieldList = list<string>
 * @psalm-type SortMap = array<string, string|int>
 * @psalm-type AdditionalParams = array<string, mixed>|string|null
 * @psalm-type IndexKeys = array<string, string|int>|list<string>
 * @psalm-type IndexOptions = array{name?: string, unique?: bool}
 */
interface DataSourceInterface
{
    /**
     * @phpstan-param ConditionMap $condition
     * @phpstan-param FieldList|null $fields
     * @phpstan-param SortMap|null $sort
     * @phpstan-param AdditionalParams $additionalParams
     *
     * @psalm-param ConditionMap $condition
     * @psalm-param FieldList|null $fields
     * @psalm-param SortMap|null $sort
     * @psalm-param AdditionalParams $additionalParams
     *
     * @phpstan-return list<array<string, mixed>>|null
     * @psalm-return list<array<string, mixed>>|null
     *
     * @throws CoreDatabaseException
     */
    public function select(
        string $dataStorageName,
        array $condition,
        ?array $fields = null,
        ?array $sort = null,
        ?int $limit = null,
        array|string|null $additionalParams = null,
        ?int $offset = null,
    ): ?array;

    /**
     * @phpstan-param array<string, mixed> $values
     * @phpstan-param AdditionalParams $additionalParams
     *
     * @psalm-param array<string, mixed> $values
     * @psalm-param AdditionalParams $additionalParams
     *
     * @throws CoreDatabaseException
     */
    public function insert(
        string $dataStorageName,
        array $values,
        array|string|null $additionalParams = null,
    ): int|string;

    /**
     * @phpstan-param array<string, mixed> $values
     * @phpstan-param ConditionMap|null $condition
     * @phpstan-param AdditionalParams $additionalParams
     *
     * @psalm-param array<string, mixed> $values
     * @psalm-param ConditionMap|null $condition
     * @psalm-param AdditionalParams $additionalParams
     *
     * @throws CoreDatabaseException
     */
    public function update(
        string $dataStorageName,
        array $values,
        ?array $condition,
        array|string|null $additionalParams = null,
        ?bool $trackChange = true,
    ): bool|int;

    /**
     * @phpstan-param ConditionMap $condition
     * @phpstan-param AdditionalParams $additionalParams
     *
     * @psalm-param ConditionMap $condition
     * @psalm-param AdditionalParams $additionalParams
     *
     * @throws CoreDatabaseException
     */
    public function exists(
        string $dataStorageName,
        array $condition,
        array|string|null $additionalParams = null,
    ): bool;

    /**
     * @phpstan-param ConditionMap $condition
     * @phpstan-param AdditionalParams $additionalParams
     *
     * @psalm-param ConditionMap $condition
     * @psalm-param AdditionalParams $additionalParams
     *
     * @throws CoreDatabaseException
     */
    public function count(
        string $dataStorageName,
        array $condition,
        array|string|null $additionalParams = null,
    ): int;

    /**
     * @phpstan-param ConditionMap $condition
     * @psalm-param ConditionMap $condition
     *
     * @throws CoreDatabaseException
     */
    public function delete(
        string $dataStorageName,
        array $condition,
    ): bool;

    /**
     * @throws CoreDatabaseException
     */
    public function beginTransaction(): void;

    /**
     * @throws CoreDatabaseException
     */
    public function commitTransaction(): void;

    /**
     * @throws CoreDatabaseException
     */
    public function rollbackTransaction(): void;

    /**
     * @phpstan-param IndexKeys $keys
     * @phpstan-param IndexOptions $options
     *
     * @psalm-param IndexKeys $keys
     * @psalm-param IndexOptions $options
     *
     * @throws CoreDatabaseException
     */
    public function createIndex(
        string $dataStorageName,
        array $keys,
        array $options = [],
    ): void;

    /**
     * @throws CoreDatabaseException
     */
    public function createDataStorage(string $dataStorageName): void;

    /**
     * @throws CoreDatabaseException
     */
    public function isDataStorageExists(string $dataStorageName): bool;
}
