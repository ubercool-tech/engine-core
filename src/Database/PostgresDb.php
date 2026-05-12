<?php

namespace Engine\Database;

use Engine\Database\Contract\DbInterface;
use Engine\Database\Exception\CoreDatabaseException;
use Engine\Logger\Contract\LoggerInterface;
use Engine\Logger\Enum\LogLevelEnum;
use Engine\Logger\Structure\LogMessage;
use PgSql\Connection;
use PgSql\Result;

class PostgresDb implements DbInterface
{
    private ?Connection $connection = null;
    private ?string $sqlError = null;

    /**
     * @param string $host
     * @param int $port
     * @param string $dbName
     * @param LoggerInterface $logger
     * @param string|null $user
     * @param string|null $password
     * @param string|null $schema
     * @param string|null $charset
     * @param bool $debug
     */
    public function __construct(
        private string $host,
        private int $port,
        private string $dbName,
        private LoggerInterface $logger,
        private ?string $user = null,
        private ?string $password = null,
        private ?string $schema = null,
        private ?string $charset = 'UTF8',
        private bool $debug = true,
    ) {
    }

    /**
     * @return Connection
     *
     * @throws CoreDatabaseException
     */
    private function getConnection(): Connection
    {
        if ($this->connection instanceof Connection) {
            return $this->connection;
        }

        $connString = sprintf(
            "host=%s port=%d dbname=%s user=%s password=%s options='--client_encoding=%s'",
            $this->host,
            $this->port,
            $this->dbName,
            $this->user ?? '',
            $this->password ?? '',
            $this->charset,
        );

        $conn = pg_connect($connString);

        if (!$conn) {
            $this->sqlError = 'PostgreSQL connect error';

            throw new CoreDatabaseException(
                message: 'PostgreSQL Connection Error',
                sourceClass: self::class,
                context: [
                    'connectionError' => $this->sqlError,
                    'connectionString' => $connString
                ]
            );
        }

        if ($this->schema) {
            $res = pg_query(
                $conn,
                'SET search_path TO "' . $this->escapeIdentifier($this->schema) . '"'
            );

            if (!$res) {
                throw new CoreDatabaseException(
                    message: 'Error while setting search_path for database',
                    context: [
                        'query' => 'SET search_path TO "' . $this->escapeIdentifier($this->schema),
                    ]
                );
            }
        }

        $this->connection = $conn;

        return $this->connection;
    }

    /**
     * @param string $queryString
     *
     * @return array|null
     *
     * @throws CoreDatabaseException
     */
    public function query(string $queryString): ?array
    {
        $result = pg_query($this->getConnection(), $queryString);

        if ($result === false) {
            $this->sqlError = pg_last_error($this->getConnection());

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
     * @throws CoreDatabaseException|CoreDatabaseException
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
                    throw new CoreDatabaseException(
                        message: 'Incorrect element structure passed to JOIN array',
                        context: [
                            'method' => __METHOD__,
                            'params'=> get_defined_vars()
                        ]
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

        $limitSql = $limit !== null ? ' LIMIT ' . $limit : '';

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

    /**
     * @param string $sourceName
     * @param array $values
     * @param array|string|null $additionalParams
     *
     * @return int|string
     *
     * @throws CoreDatabaseException
     */
    public function insert(
        string $sourceName,
        array $values,
        array|string|null $additionalParams = null,
    ): int|string {
        if (count($values) === 0) {
            throw new CoreDatabaseException(
                message: 'Empty INSERT values bag',
                context: [
                    'method' => __METHOD__,
                    'params'=> get_defined_vars()
                ]
            );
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

    /**
     * @param string $destinationName
     * @param array $values
     * @param array|null $condition
     * @param array|string|null $additionalParams
     * @param bool|null $trackChange
     *
     * @return bool|int
     *
     * @throws CoreDatabaseException
     */
    public function update(
        string $destinationName,
        array $values,
        ?array $condition,
        array|string|null $additionalParams = null,
        ?bool $trackChange = true,
    ): bool|int {
        if (count($values) === 0) {
            throw new CoreDatabaseException(
                message: 'Empty UPDATE values bag',
                context: [
                    'method' => __METHOD__,
                    'params'=> get_defined_vars()
                ]
            );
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

    /**
     * @param string $destinationName
     * @param array $condition
     * @param array|string|null $additionalParams
     *
     * @return bool
     *
     * @throws CoreDatabaseException
     */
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

    /**
     * @param string $destinationName
     * @param array $condition
     * @param array|string|null $additionalParams
     *
     * @return int
     *
     * @throws CoreDatabaseException
     */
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

    /**
     * @return void
     *
     * @throws CoreDatabaseException
     */
    public function beginTransaction(): void
    {
        if (!pg_query($this->getConnection(), 'BEGIN')) {
            $this->fail(__METHOD__, 'BEGIN');
        }
    }

    /**
     * @return void
     *
     * @throws CoreDatabaseException
     */
    public function commitTransaction(): void
    {
        if (!pg_query($this->getConnection(), 'COMMIT')) {
            $this->fail(__METHOD__, 'COMMIT');
        }
    }

    /**
     * @return void
     *
     * @throws CoreDatabaseException
     */
    public function rollbackTransaction(): void
    {
        if (!pg_query($this->getConnection(), 'ROLLBACK')) {
            $this->fail(__METHOD__, 'ROLLBACK');
        }
    }

    /**
     * @param array|null $conditionParam
     *
     * @return array
     * @throws CoreDatabaseException
     */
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

                    throw new CoreDatabaseException(
                        message: "Operator {$op} supports only NULL or boolean",
                        context: [
                            'method' => __METHOD__,
                            'whereConfig' => $conditionParam
                        ]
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

    /**
     * @param string $sql
     * @param array $params
     *
     * @return false|mixed|Result
     *
     * @throws CoreDatabaseException
     */
    private function prepareAndExecute(string $sql, array $params): mixed
    {
        $start = microtime(true);

        $sql = $this->convertPlaceholders($sql);

        $result = pg_query_params(
            $this->getConnection(),
            $sql,
            $params
        );

        if ($result === false) {
            $this->fail(__METHOD__, $sql);
        }

        $timeMs = (microtime(true) - $start) * 1000;

        $this->logQuery($sql, $params, $timeMs);

        return $result;
    }

    /**
     * @param string $sql
     *
     * @return string
     */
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

    /**
     * @param string $identifier
     *
     * @return string
     */
    private function escapeIdentifier(string $identifier): string
    {
        return str_replace('"', '""', $identifier);
    }

    /**
     * @param string $method
     * @param string $sql
     *
     * @return void
     *
     * @throws CoreDatabaseException
     */
    private function fail(string $method, string $sql): void
    {
        $this->sqlError = pg_last_error($this->getConnection());

        if ($this->debug) {
            echo $this->sqlError . ' ';
            echo $sql;
        }

        throw new CoreDatabaseException(
            message: 'Error occurred while executing query',
            sourceClass: self::class,
            context: [
                'method' => $method,
                'sql' => $sql,
                'error' => $this->sqlError,
            ]
        );
    }

    /**
     * @param string $sql
     * @param array $params
     * @param float $timeMs
     *
     * @return void
     */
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
                sourceClass: self::class,
                level: LogLevelEnum::INFO,
            )
        );
    }
}
