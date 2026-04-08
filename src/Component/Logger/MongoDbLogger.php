<?php

namespace Engine\Component\Logger;

use Engine\Component\Db\exception\DatabaseException;
use Engine\Component\Helper\ObjectHelper;
use Engine\Component\Logger\Dto\LogMessage;
use Engine\Component\Logger\Enum\LogLevelEnum;
use Engine\Component\Logger\Interface\LoggerInterface;
use Engine\Component\Db\MongoDb as MongoDbInstance;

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