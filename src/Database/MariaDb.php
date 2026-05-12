<?php

namespace Engine\Database;

use Engine\Database\Contract\DbInterface;
use Engine\Database\Exception\CoreDatabaseException;
use Engine\Logger\Contract\LoggerInterface;
use Engine\Logger\Enum\LogLevelEnum;
use Engine\Logger\Structure\LogMessage;
use InvalidArgumentException;
use mysqli;
use mysqli_sql_exception;
use mysqli_stmt;

class MariaDb implements DbInterface
{
    private mysqli $connection;
    private ?string $sqlError = null;
    private LoggerInterface $logger;
    private bool $debug = true;

    /**
     * @param string $host
     * @param int $port
     * @param string $dbName
     * @param LoggerInterface $logger
     * @param string|null $user
     * @param string|null $password
     * @param string|null $schema
     * @param string $charset
     *
     * @throws CoreDatabaseException
     */
    public function __construct(
        string $host,
        int $port,
        string $dbName,
        LoggerInterface $logger,
        ?string $user = null,
        ?string $password = null,
        ?string $schema = null,
        string $charset = 'utf8mb4',
    ) {
        $this->logger = $logger;

        $mysqli = new mysqli(
            $host,
            $user ?? '',
            $password ?? '',
            $dbName,
            $port
        );

        if ($mysqli->connect_errno) {
            $this->sqlError = $mysqli->connect_error;

            throw new CoreDatabaseException(
                message: 'Error connecting to MariaDB',
                sourceClass: self::class,
                context: [
                    'connectionError' => $this->sqlError
                ]

            );
        }

        if (!$mysqli->set_charset($charset)) {
            $this->sqlError = $mysqli->error;

            throw new CoreDatabaseException(
                message: 'Error while performing SET NAMES',
                context: [
                    'charset' => $charset,
                    'error' => $mysqli->error,
                ]
            );
        }

        if ($schema) {
            if (!$mysqli->query('USE `' . $this->escapeIdentifier($schema) . '`')) {
                $this->sqlError = $mysqli->error;

                throw new CoreDatabaseException(
                    message: 'Error occurred while performing USE schema',
                    sourceClass: self::class,
                    context: [
                        'schema' => $schema,
                        'error' => $mysqli->error,
                    ]
                );
            }
        }

        $this->connection = $mysqli;
    }

    /**
     * @param string $queryString
     *
     * @return array|null
     */
    public function query(string $queryString): ?array
    {
        $result = $this->connection->query($queryString);

        if ($result === false) {
            $this->sqlError = $this->connection->error;

            if ($this->debug) {
                echo $this->sqlError . ' ';
                echo $queryString;
            }

            return null;
        }

        if ($result === true) {
            return null;
        }

        $rows = $result->fetch_all(MYSQLI_ASSOC);
        $result->free();

        return count($rows) > 0 ? iterator_to_array($rows) : null;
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
                    fn (string $f) => $this->escapeField(str_replace(',', '.', $f)),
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
                        sourceClass: self::class,
                        context: get_defined_vars(),
                    );
                }

                $joinSql .= ' '
                    . strtoupper($type)
                    . ' `'
                    . $this->escapeIdentifier($table)
                    . '` ON '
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
            . ' FROM `' . $this->escapeIdentifier($destinationName) . '`'
            . $joinSql
            . $whereSql
            . $orderBySql
            . $limitSql;

        $stmt = $this->prepareAndExecute($sql, $whereParams);
        $result = $stmt->get_result();

        if ($result === false) {
            $this->fail($sql, get_defined_vars());
        }

        $rows = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return count($rows) > 0 ? $rows : null;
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
                message: 'Empty INSERT data bag',
                sourceClass: self::class,
                context: get_defined_vars()
            );
        }

        $columns = array_keys($values);
        $placeholders = implode(',', array_fill(0, count($columns), '?'));

        $columnsSql = implode(
            ',',
            array_map(
                fn (string $c): string => '`' . $this->escapeIdentifier($c) . '`',
                $columns
            )
        );

        $sql = 'INSERT INTO `' . $this->escapeIdentifier($sourceName) . '`'
            . ' (' . $columnsSql . ') VALUES (' . $placeholders . ')'
            . ($additionalParams ? ' ' . (string) $additionalParams : '');

        $stmt = $this->prepareAndExecute($sql, array_values($values));
        $affected = $stmt->affected_rows;
        $stmt->close();

        if ($affected < 1 && $this->connection->errno) {
            $this->fail($sql, get_defined_vars());
        }

        return $this->connection->insert_id;
    }

    /**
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
            throw new CoreDatabaseException('Empty UPDATE data');
        }

        $setParts = [];
        $setParams = [];

        foreach ($values as $key => $value) {
            if ($value === '') {
                $setParts[] = '`' . $this->escapeIdentifier((string) $key) . '` = NULL';
                continue;
            }

            $setParts[] = '`' . $this->escapeIdentifier((string) $key) . '` = ?';
            $setParams[] = $value;
        }

        [$whereSql, $whereParams] = $this->buildWhere($condition);

        $sql = 'UPDATE `' . $this->escapeIdentifier($destinationName) . '`'
            . ' SET ' . implode(', ', $setParts)
            . $whereSql
            . ($additionalParams ? ' ' . (string) $additionalParams : '');

        $stmt = $this->prepareAndExecute($sql, array_merge($setParams, $whereParams));
        $affected = $stmt->affected_rows;
        $stmt->close();

        if ($this->connection->errno) {
            $this->fail($sql, get_defined_vars());
        }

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
            . ' FROM `' . $this->escapeIdentifier($destinationName) . '`'
            . $whereSql
            . ($additionalParams ? ' ' . (string) $additionalParams : '')
            . ' LIMIT 1';

        $stmt = $this->prepareAndExecute($sql, $params);
        $result = $stmt->get_result();

        if ($result === false) {
            $this->fail($sql, get_defined_vars());
        }

        $row = $result->fetch_assoc();
        $stmt->close();

        return $row !== null;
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

        $sql = 'SELECT COUNT(`id`) AS `count`'
            . ' FROM `' . $this->escapeIdentifier($destinationName) . '`'
            . $whereSql
            . ($additionalParams ? ' ' . (string) $additionalParams : '');

        $stmt = $this->prepareAndExecute($sql, $params);
        $result = $stmt->get_result();

        if ($result === false) {
            $this->fail($sql, get_defined_vars());
        }

        $row = $result->fetch_assoc();
        $stmt->close();

        return (int) ($row['count'] ?? 0);
    }

    /**
     * @return void
     *
     * @throws CoreDatabaseException
     */
    public function beginTransaction(): void
    {
        if (!$this->connection->begin_transaction()) {
            $this->fail('BEGIN TRANSACTION');
        }
    }

    /**
     * @return void
     *
     * @throws CoreDatabaseException
     */
    public function commitTransaction(): void
    {
        if (!$this->connection->commit()) {
            $this->fail('COMMIT');
        }
    }

    /**
     * @return void
     *
     * @throws CoreDatabaseException
     */
    public function rollbackTransaction(): void
    {
        if (!$this->connection->rollback()) {
            $this->fail('ROLLBACK');
        }
    }

    /**
     * @param array|null $conditionParam
     *
     * @return array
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
                $function = $value['function'] ?? null;

                $wrap = function() use ($function) {
                    return $function ? $function . '(?)' : '?';
                };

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
                    if ($val === null) {
                        continue;
                    }

                    if (!is_array($val)) {
                        $valArr = [$val];
                    } else {
                        $valArr = $val;
                    }

                    if (array_keys($valArr) !== range(0, count($valArr) - 1)) {
                        throw new InvalidArgumentException(
                            "IN operator expects list array, associative array given"
                        );
                    }

                    if (count($valArr) === 0) {
                        continue;
                    }

                    $placeholders = [];
                    foreach ($valArr as $v) {
                        $placeholders[] = $wrap();
                        $params[] = $v;
                    }

                    $parts[] = $col . ' IN (' . implode(',', $placeholders) . ')';
                    continue;
                }

                if ($op === 'BETWEEN') {
                    $from = $val[0] ?? null;
                    $to = $val[1] ?? null;

                    if ($from === null || $to === null) {
                        continue;
                    }

                    $parts[] = $col . ' BETWEEN ' . $wrap() . ' AND ' . $wrap();
                    $params[] = $from;
                    $params[] = $to;
                    continue;
                }

                $parts[] = $col . ' ' . $op . ' ' . $wrap();
                $params[] = $val;
                continue;
            }

            if (is_array($value) && !isset($value['operator']) && !isset($value['value'])) {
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
     * @return mysqli_stmt
     *
     * @throws CoreDatabaseException
     */
    private function prepareAndExecute(string $sql, array $params): mysqli_stmt
    {
        try {
            $stmt = $this->connection->prepare($sql);
        } catch (Mysqli_sql_exception)  {
            $stmt = false;
        }

        if ($stmt === false) {
            $this->fail($sql, get_defined_vars());
        }

        if (!empty($params)) {
            $types = '';
            $bind = [];

            foreach ($params as $i => $value) {

                if (is_int($value)) {
                    $types .= 'i';
                    $bind[$i] = $value;
                    continue;
                }

                if (is_float($value)) {
                    $types .= 'd';
                    $bind[$i] = $value;
                    continue;
                }

                $types .= 's';
                $bind[$i] = (string)$value;
            }

            $refs = [];
            $refs[] = $types;

            foreach ($bind as $k => $v) {
                $refs[] = &$bind[$k];
            }

            call_user_func_array([$stmt, 'bind_param'], $refs);
        }

        $start = microtime(true);

        if (!$stmt->execute()) {
            $stmt->close();
            $this->fail($sql, get_defined_vars());
        }

        $timeMs = (microtime(true) - $start) * 1000;

        $this->logQuery($sql, $params, $timeMs);

        return $stmt;
    }

    /**
     * @param string $identifier
     *
     * @return string
     */
    private function escapeIdentifier(string $identifier): string
    {
        return str_replace('`', '``', $identifier);
    }

    private function escapeField(string $field): string
    {
        $field = trim($field);

        if ($field === '*') {
            return '*';
        }

        // --- AS ---
        if (stripos($field, ' as ') !== false) {
            [$left, $alias] = preg_split('/\s+as\s+/i', $field);

            return $this->escapeField($left)
                . ' AS `'
                . $this->escapeIdentifier($alias)
                . '`';
        }

        // --- table.column ---
        if (str_contains($field, '.')) {
            [$table, $column] = explode('.', $field, 2);

            if ($column === '*') {
                return '`' . $this->escapeIdentifier($table) . '`.*';
            }

            return '`'
                . $this->escapeIdentifier($table)
                . '`.`'
                . $this->escapeIdentifier($column)
                . '`';
        }

        return '`' . $this->escapeIdentifier($field) . '`';
    }

    /**
     * @param string $sql
     * @param array|null $params
     *
     * @return void
     *
     * @throws CoreDatabaseException
     */
    private function fail(
        string $sql,
        ?array $params = null,
    ): void
    {
        $this->sqlError = $this->connection->error;

        if ($this->debug) {
            echo $this->sqlError . ' ';
            echo $sql;
        }

        throw new CoreDatabaseException(
            message: 'MariaDB error occurred',
            sourceClass: self::class,
            context: [
                'error' => $this->connection->error,
                'sql' => $sql,
                'params' => $params,
            ]
        );
    }

    /**
     * @param mixed $value
     *
     * @return string|array
     */
    public function escapeValue(mixed $value): string|array
    {
        if ($value === null) {
            return 'NULL';
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        if (is_array($value)) {
            return array_map(fn($v) => $this->escapeValue($v), $value);
        }

        return "'" . $this->connection->real_escape_string((string) $value) . "'";
    }

    /**
     * @param string $sql
     * @param array $params
     *
     * @return string
     */
    private function interpolateQuery(string $sql, array $params): string
    {
        if (empty($params)) {
            return $sql;
        }

        $escapedParams = array_map(
            fn($v) => $this->escapeValue($v),
            $params
        );

        $segments = explode('?', $sql);
        $result = '';

        foreach ($segments as $i => $segment) {
            $result .= $segment;

            if (array_key_exists($i, $escapedParams)) {
                $result .= $escapedParams[$i];
            }
        }

        return $result;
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

        $interpolated = $this->interpolateQuery($sql, $params);

        $this->logger->log(
            new LogMessage(
                message: sprintf(
                    "[SQL] (%0.3f ms)\n%s\n[BINDINGS] %s",
                    $timeMs,
                    $interpolated,
                    json_encode($params, JSON_UNESCAPED_UNICODE)
                ),
                sourceClass: self::class,
                level: LogLevelEnum::INFO,
            )
        );
    }
}
