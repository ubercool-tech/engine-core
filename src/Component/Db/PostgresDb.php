<?php

namespace Engine\Component\Db;

use Engine\Component\Db\Exception\DatabaseException;
use Engine\Component\Db\Interface\DbInterface;
use Engine\Component\Engine\Exception\Database\EngineDatabaseException;
use Engine\Component\Logger\Dto\LogMessage;
use Engine\Component\Logger\Interface\LoggerInterface;
use InvalidArgumentException;

class PostgresDb implements DbInterface
{
    private $connection;
    private ?string $sqlError = null;
    private LoggerInterface $logger;
    private bool $debug = true;

    public function __construct(
        string $host,
        int $port,
        string $dbName,
        LoggerInterface $logger,
        ?string $user = null,
        ?string $password = null,
        ?string $schema = null,
        string $charset = 'UTF8',
    ) {
        $this->logger = $logger;

        $connString = sprintf(
            'host=%s port=%d dbname=%s user=%s password=%s',
            $host,
            $port,
            $dbName,
            $user ?? '',
            $password ?? ''
        );

        $conn = pg_connect($connString);

        if (!$conn) {
            $this->sqlError = 'PostgreSQL connect error';

            $this->logger->log(
                new LogMessage(
                    message: $this->sqlError,
                    class: get_class($this),
                ),
            );

            throw new DatabaseException('Ошибка подключения к базе данных');
        }

        if ($schema) {
            $res = pg_query(
                $conn,
                'SET search_path TO "' . $this->escapeIdentifier($schema) . '"'
            );

            if (!$res) {
                throw new DatabaseException('Ошибка выбора схемы базы данных');
            }
        }

        $this->connection = $conn;
    }

    /**
     * @param string $queryString
     *
     * @return array|null
     */
    public function query(string $queryString): ?array
    {
        $result = pg_query($this->connection, $queryString);

        if ($result === false) {
            $this->sqlError = pg_last_error($this->connection);

            if ($this->debug) {
                echo $this->sqlError . ' ';
                echo $queryString;
            }

            return null;
        }

        if (pg_num_rows($result) === 0) {
            return null;
        }

        return pg_fetch_all($result) ?: null;
    }

    /**
     * @param string $destinationName
     * @param array $condition
     * @param array|null $fields
     * @param array|null $sort
     * @param int|null $limit
     * @param array|string|null $additionalParams
     *
     * @return array|null
     *
     * @throws DatabaseException
     */
    public function select(
        string $destinationName,
        array $condition,
        ?array $fields = null,
        ?array $sort = null,
        ?int $limit = null,
        array|string|null $additionalParams = null,
    ): ?array {
        [$whereSql, $whereParams] = $this->buildWhere($condition);

        $fieldsSql = '*';

        if ($fields && count($fields) > 0) {
            $fieldsSql = implode(
                ', ',
                array_map(
                    function (string $f): string {

                        if ($f === '*') {
                            return '*';
                        }

                        if (str_contains($f, '.')) {
                            [$table, $column] = explode('.', $f, 2);

                            if ($column === '*') {
                                return '"' . $this->escapeIdentifier($table) . '".*';
                            }

                            return '"'
                                . $this->escapeIdentifier($table)
                                . '"."'
                                . $this->escapeIdentifier($column)
                                . '"';
                        }

                        return '"' . $this->escapeIdentifier($f) . '"';
                    },
                    $fields
                )
            );
        }

        $joinSql = '';

        if (
            is_array($additionalParams)
            && array_key_exists('join', $additionalParams)
        ) {
            foreach ($additionalParams['join'] as $join) {
                [$type, $table, $on] = $join;

                if ($type === null) {
                    throw new EngineDatabaseException(
                        'Incorrect element structure passed to JOIN array'
                    );
                }

                $joinSql .= ' '
                    . strtoupper($type)
                    . ' "'
                    . $this->escapeIdentifier($table)
                    . '" ON '
                    . $on;
            }
        }

        $orderBySql = '';

        if ($sort && count($sort) > 0) {
            $parts = [];

            foreach ($sort as $key => $dir) {
                $direction = strtoupper($dir) === 'DESC' ? 'DESC' : 'ASC';
                $parts[] = $key . ' ' . $direction;
            }

            $orderBySql = ' ORDER BY ' . implode(', ', $parts);
        }

        $limitSql = $limit !== null ? ' LIMIT ' . (int)$limit : '';

        $sql = 'SELECT ' . $fieldsSql
            . ' FROM "' . $this->escapeIdentifier($destinationName) . '"'
            . $joinSql
            . $whereSql
            . $orderBySql
            . $limitSql;

        $result = $this->prepareAndExecute($sql, $whereParams);

        $rows = pg_fetch_all($result);

        return $rows ?: null;
    }

    public function insert(
        string $sourceName,
        array $values,
        array|string|null $additionalParams = null,
    ): int|string {
        if (count($values) === 0) {
            throw new DatabaseException('Нет данных для INSERT');
        }

        $columns = array_keys($values);
        $placeholders = implode(',', array_fill(0, count($columns), '?'));

        $columnsSql = implode(
            ',',
            array_map(
                fn (string $c): string => '"' . $this->escapeIdentifier($c) . '"',
                $columns
            )
        );

        $sql = 'INSERT INTO "' . $this->escapeIdentifier($sourceName) . '"'
            . ' (' . $columnsSql . ') VALUES (' . $placeholders . ')'
            . ' RETURNING id';

        $result = $this->prepareAndExecute($sql, array_values($values));

        $row = pg_fetch_assoc($result);

        return $row['id'] ?? 0;
    }

    public function update(
        string $destinationName,
        array $values,
        ?array $condition,
        array|string|null $additionalParams = null,
        ?bool $trackChange = true,
    ): bool|int {
        if (count($values) === 0) {
            throw new DatabaseException('Нет данных для UPDATE');
        }

        $setParts = [];
        $setParams = [];

        foreach ($values as $key => $value) {
            if ($value === '') {
                $setParts[] = '"' . $this->escapeIdentifier((string)$key) . '" = NULL';
                continue;
            }

            $setParts[] = '"' . $this->escapeIdentifier((string)$key) . '" = ?';
            $setParams[] = $value;
        }

        [$whereSql, $whereParams] = $this->buildWhere($condition);

        $sql = 'UPDATE "' . $this->escapeIdentifier($destinationName) . '"'
            . ' SET ' . implode(', ', $setParts)
            . $whereSql
            . ($additionalParams ? ' ' . (string)$additionalParams : '');

        $result = $this->prepareAndExecute(
            $sql,
            array_merge($setParams, $whereParams)
        );

        $affected = pg_affected_rows($result);

        if ($affected > 0) {
            return true;
        }

        return $trackChange === false;
    }

    public function exists(
        string $destinationName,
        array $condition,
        array|string|null $additionalParams = null,
    ): bool {
        [$whereSql, $params] = $this->buildWhere($condition);

        $sql = 'SELECT 1'
            . ' FROM "' . $this->escapeIdentifier($destinationName) . '"'
            . $whereSql
            . ($additionalParams ? ' ' . (string)$additionalParams : '')
            . ' LIMIT 1';

        $result = $this->prepareAndExecute($sql, $params);

        return pg_num_rows($result) > 0;
    }

    public function count(
        string $destinationName,
        array $condition,
        array|string|null $additionalParams = null,
    ): int {
        [$whereSql, $params] = $this->buildWhere($condition);

        $sql = 'SELECT COUNT(*) AS count'
            . ' FROM "' . $this->escapeIdentifier($destinationName) . '"'
            . $whereSql
            . ($additionalParams ? ' ' . (string)$additionalParams : '');

        $result = $this->prepareAndExecute($sql, $params);

        $row = pg_fetch_assoc($result);

        return (int)($row['count'] ?? 0);
    }

    public function beginTransaction(): void
    {
        if (!pg_query($this->connection, 'BEGIN')) {
            $this->fail('Error while BEGIN TRANSACTION', 'BEGIN');
        }
    }

    public function commitTransaction(): void
    {
        if (!pg_query($this->connection, 'COMMIT')) {
            $this->fail('Error while COMMIT', 'COMMIT');
        }
    }

    public function rollbackTransaction(): void
    {
        if (!pg_query($this->connection, 'ROLLBACK')) {
            $this->fail('Error while ROLLBACK', 'ROLLBACK');
        }
    }

    private function buildWhere(?array $conditionParam): array
    {
        if (!$conditionParam || count($conditionParam) === 0) {
            return ['', []];
        }

        $parts = [];
        $params = [];

        foreach ($conditionParam as $key => $value) {
            $col = $key;

            if (
                is_array($value)
                && array_key_exists('operator', $value)
                && array_key_exists('value', $value)
            ) {
                $op = strtoupper($value['operator']);
                $val = $value['value'];

                if ($op === 'IS' || $op === 'IS NOT') {

                    if ($val === null) {
                        $parts[] = $col . ' ' . $op . ' NULL';
                        continue;
                    }

                    if (is_bool($val)) {
                        $parts[] = $col . ' ' . $op . ' ' . ($val ? 'TRUE' : 'FALSE');
                        continue;
                    }

                    throw new InvalidArgumentException(
                        "Operator {$op} supports only NULL or boolean"
                    );
                }

                if ($op === 'IN') {
                    $valArr = is_array($val) ? $val : [$val];

                    if (count($valArr) === 0) {
                        continue;
                    }

                    $placeholders = implode(',', array_fill(0, count($valArr), '?'));
                    $parts[] = $col . ' IN (' . $placeholders . ')';

                    foreach ($valArr as $v) {
                        $params[] = $v;
                    }

                    continue;
                }

                $parts[] = $col . ' ' . $op . ' ?';
                $params[] = $val;
                continue;
            }

            if (is_array($value)) {

                if (count($value) === 0) {
                    continue;
                }

                $placeholders = implode(',', array_fill(0, count($value), '?'));
                $parts[] = $col . ' IN (' . $placeholders . ')';

                foreach ($value as $v) {
                    $params[] = $v;
                }

                continue;
            }

            if ($value !== null) {
                $parts[] = $col . ' = ?';
                $params[] = $value;
            }
        }

        if (count($parts) === 0) {
            return ['', []];
        }

        return [' WHERE ' . implode(' AND ', $parts), $params];
    }

    private function prepareAndExecute(string $sql, array $params)
    {
        $start = microtime(true);

        $sql = $this->convertPlaceholders($sql);

        $result = pg_query_params(
            $this->connection,
            $sql,
            $params
        );

        if ($result === false) {
            $this->fail('Error while EXECUTE', $sql);
        }

        $timeMs = (microtime(true) - $start) * 1000;

        $this->logQuery($sql, $params, $timeMs);

        return $result;
    }

    private function convertPlaceholders(string $sql): string
    {
        $i = 1;

        return preg_replace_callback(
            '/\?/',
            function () use (&$i) {
                return '$' . $i++;
            },
            $sql
        );
    }

    private function escapeIdentifier(string $identifier): string
    {
        return str_replace('"', '""', $identifier);
    }

    private function fail(string $prefix, string $sql): void
    {
        $this->sqlError = pg_last_error($this->connection);

        if ($this->debug) {
            echo $this->sqlError . ' ';
            echo $sql;
        }

        $this->logger->log(
            new LogMessage(
                message: $prefix . ': ' . $sql . '; ERR: ' . $this->sqlError,
                class: get_class($this),
            )
        );

        throw new DatabaseException('Ошибка во время выполнения запроса');
    }

    private function logQuery(string $sql, array $params, float $timeMs): void
    {
        if (!$this->debug) {
            return;
        }

        $this->logger->log(
            new LogMessage(
                message: sprintf(
                    "[SQL] (%0.3f ms)\n%s\n[BINDINGS] %s",
                    $timeMs,
                    $sql,
                    json_encode($params, JSON_UNESCAPED_UNICODE)
                ),
                class: get_class($this),
            )
        );
    }
}
