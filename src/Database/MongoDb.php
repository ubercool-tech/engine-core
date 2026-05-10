<?php

namespace Engine\Database;

use Engine\Database\Contract\DbInterface;
use Engine\Database\Exception\DatabaseException;
use Engine\Database\Exception\DataNotFoundException;
use Engine\Logger\Contract\LoggerInterface;
use MongoDB\Driver\BulkWrite;
use MongoDB\Driver\Command;
use MongoDB\Driver\Exception\Exception;
use MongoDB\Driver\Exception\RuntimeException;
use MongoDB\Driver\Manager;
use MongoDB\Driver\Query;
use Throwable;

class MongoDb implements DbInterface
{
    private Manager $mongo;

    private LoggerInterface $logger;

    private bool $debug = false;

    /**
     * @param string $host
     * @param int $port
     * @param string $dbName
     * @param LoggerInterface $logger
     * @throws DatabaseException
     */
    public function __construct(
        string $host,
        int $port,
        private string  $dbName,
        LoggerInterface $logger,
    )
    {
        try {
            $this->mongo = new Manager(
                "mongodb://"
                . $host . ":"
                . $port . '/' . $dbName
            );

        } catch (Throwable $e) {
            throw new DatabaseException('Error setting up MongoDB instance', 0, $e);
        }
    }

    /**
     * @param string $destinationName
     * @param array $condition
     * @param array|null $fields
     * @param array|null $sort
     * @param int|null $limit
     * @param array|string|null $additionalParams
     *
     * @return array
     *
     * @throws DatabaseException
     * @throws Exception
     */
    public function select(
        string $destinationName,
        array $condition,
        ?array $fields = null,
        ?array $sort = null,
        ?int $limit = null,
        array|string|null $additionalParams = null,
    ): array
    {
        $collection = $destinationName;
        $search_array = $condition;
        $prj_array = $fields;
        $sort_array = $sort;
        try {
            $opts = [];
            if ($sort_array) {
                if (!is_array($sort_array)) {
                    $sort_array = [$sort_array];
                }
                $opts['sort'] = $sort_array;
            }
            if ($prj_array) {
                if (!is_array($prj_array)) {
                    $prj_array = [$prj_array];
                }
                $opts['projection'] = $prj_array;
            }
            if ($limit) {
                $opts['limit'] = $limit;
            }
            if ($query = new Query($search_array, $opts)) {
                if ($data = $this->mongo->executeQuery($this->dbName . '.' . $collection, $query)) {
                    $data->setTypeMap(['root' => 'array', 'document' => 'array', 'array' => 'array']);

                    return iterator_to_array($data);
                }
            }
        } catch (RuntimeException $e) {
            throw new DatabaseException('Error occurred while running mongoDB SELECT', 0, $e);
        }

        return [];
    }

    /**
     * @param $collection
     * @param $data
     * @param array $condition
     * @param false $upsert
     * @param false $multi
     * @param false $ordered
     *
     * @return bool
     *
     * @throws DatabaseException
     */
    public function upsert(
        $collection,
        $data,
        array $condition = [],
        bool $upsert = false,
        bool $multi = false,
        bool $ordered = true
    ): bool
    {
        try {
            $n_opts = array();
            if ($upsert) {
                $n_opts['upsert'] = true;
            }
            if ($multi) {
                $n_opts['multi'] = true;
            }
            $bulk = new BulkWrite(['ordered' => $ordered]);
            $bulk->update(
                $condition,
                $data,
                $n_opts
            );
            $result = $this->mongo->executeBulkWrite($this->dbName . '.' . $collection, $bulk);
            return ($result->getMatchedCount() > 0
                    and $result->getModifiedCount() > 0)
                or ($result->getMatchedCount() == 0
                    and $result->getUpsertedCount() > 0);
        } catch (Throwable $e) {
            throw new DatabaseException('Error occurred while running mongoDB UPSERT', 0, $e);
        }
    }

    /**
     * @param string $sourceName
     * @param array $values
     * @param array|string|null $additionalParams
     *
     * @return int|string
     *
     * @throws DatabaseException
     */
    public function insert(
        string $sourceName,
        array $values,
        array|string|null $additionalParams = null,
    ): int|string
    {
        try {
            $bulk = new BulkWrite(['ordered' => true]);
            $id = $bulk->insert($values);
            $result = $this->mongo->executeBulkWrite($this->dbName . '.' . $sourceName, $bulk);
            if ($result->getInsertedCount() > 0) {
                return (string)$id;
            }
        } catch (Throwable $e) {
            throw new DatabaseException('Error occurred while running mongoDB INSERT', 0, $e);
        }

        return 0;
    }

    /**
     * @throws DatabaseException
     */
    public function delete(
        string $collection,
        array  $condition,
    ): bool
    {
        try {
            $bulk = new BulkWrite(['ordered' => false]);
            $bulk->delete($condition);
            $result = $this->mongo->executeBulkWrite($this->dbName . '.' . $collection, $bulk);
            if ($result->getDeletedCount() > 0) {
                return true;
            }
        } catch (RuntimeException $e) {
            throw new DatabaseException($e);
        }

        return false;
    }

    /**
     * @param $collection
     * @param $filed
     * @param array $query
     *
     * @return false|mixed
     * @throws DatabaseException
     */
    public function distinct($collection, $filed, array $query = []): mixed
    {
        try {
            if (!empty($query)) {
                $command = new Command(["distinct" => $collection, "key" => $filed, "query" => $query]);
            } else {
                $command = new Command(["distinct" => $collection, "key" => $filed]);
            }

            if ($data = $this->mongo->executeCommand($this->dbName, $command)) {
                $data->setTypeMap(['root' => 'array', 'document' => 'array', 'array' => 'array']);
                $parsed_data = iterator_to_array($data);
                if (!empty($parsed_data[0]['values'])) {
                    return $parsed_data[0]['values'];
                }
            }
        } catch (Throwable $e) {
            throw new DatabaseException('Error occurred while running mongoDB DISTINCT', 0, $e);
        }

        return false;
    }

    /**
     * @throws DatabaseException
     */
    public function count(
        string $destinationName,
        array $condition,
        array|string|null $additionalParams = null
    ): int
    {
        if (!empty($condition)) {
            $command = new Command(["count" => $destinationName, "query" => $condition]);
        } else {
            $command = new Command(["count" => $destinationName]);
        }
        try {
            $data = $this->mongo->executeCommand($this->dbName, $command);
            $data->setTypeMap(['root' => 'array', 'document' => 'array', 'array' => 'array']);
            $count = iterator_to_array($data);
            if ($count[0]['ok'] == 1) {
                return $count[0]['n'];
            }
        } catch (Throwable $e) {
            throw new DatabaseException('Error occurred while running mongoDB COUNT', 0, $e);
        }

        return 0;
    }

    /**
     * @param string $collection
     * @param array $query
     * @param int $limit
     *
     * @return array
     *
     * @throws Exception
     */
    public function aggregate(
        string $collection,
        array  $query,
        int $limit = 1000,
    ): array
    {
        $command = new Command(['aggregate' => $collection, 'pipeline' => $query, 'cursor' => ['batchSize' => $limit]]);
        $data = $this->mongo->executeCommand($this->dbName, $command);
        $data->setTypeMap(['root' => 'array', 'document' => 'array', 'array' => 'array']);

        return iterator_to_array($data);
    }

    /**
     * @param string $destinationName
     * @param array $values
     * @param array|null $condition
     * @param array|string|null $additionalParams
     * @param bool|null $trackChange
     *
     * @return bool
     *
     * @throws DatabaseException
     */
    public function update(
        string $destinationName,
        array $values,
        ?array $condition,
        array|string|null $additionalParams = null,
        ?bool $trackChange = true
    ): bool
    {
        return $this->upsert(
            $destinationName,
            $values,
            $condition,
            $additionalParams['upsert'] ?? false,
            $additionalParams['multi'] ?? false,
            $additionalParams['ordered'] ?? false,
        );
    }

    /**
     * @param string $destinationName
     * @param array $condition
     * @param array|string|null $additionalParams
     *
     * @return bool
     *
     * @throws DataNotFoundException|DatabaseException
     */
    public function exists(
        string $destinationName,
        array $condition,
        array|string|null $additionalParams = null
    ): bool
    {
        return $this->count(
                $destinationName,
                $condition,
            ) > 0;
    }

    /**
     * @throws DatabaseException
     */
    public function beginTransaction(): void
    {
        throw new DatabaseException('Transactions are not supported');
    }

    /**
     * @throws DatabaseException
     */
    public function commitTransaction(): void
    {
        throw new DatabaseException('Transactions are not supported');
    }

    /**
     * @throws DatabaseException
     */
    public function rollbackTransaction(): void
    {
        throw new DatabaseException('Transactions are not supported');
    }
}
