<?php

namespace Engine\Logger;

use Engine\Database\Exception\DatabaseException;
use Engine\Database\MongoDb as MongoDbInstance;
use Engine\Helper\ObjectHelper;
use Engine\Logger\Contract\LoggerInterface;
use Engine\Logger\Structure\LogMessage;
use Engine\Logger\Enum\LogLevelEnum;

class MongoDbLogger implements LoggerInterface
{
    public function __construct(
        public string $logLevel,
        public MongoDbInstance $mongoDb,
        public ?string $collectionName = 'appLog'
    ) {}

    /**
     * @param LogMessage $message
     *
     * @return void
     * @throws DatabaseException
     */
    public function log(LogMessage $message): void
    {
        if ($message->messageLevel->value > LogLevelEnum::{$this->logLevel}->value) {
            return;
        }

        $this
            ->mongoDb
            ->insert(
                sourceName: $this->collectionName,
                values: ObjectHelper::getAsArray($message)
            );
    }
}