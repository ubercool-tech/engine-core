<?php

namespace Engine\Logger;

use Engine\Database\Exception\CoreDatabaseException;
use Engine\Database\MongoDb as MongoDbInstance;
use Engine\Helper\ObjectHelper;
use Engine\Logger\Contract\LoggerInterface;
use Engine\Logger\Contract\LogMessageInterface;
use Engine\Logger\Contract\LogMessageLevelInterface;
use Engine\Logger\Structure\LogMessage;
use Engine\Logger\Enum\LogLevelEnum;

class MongoDbLogger implements LoggerInterface
{
    public function __construct(
        public MongoDbInstance $mongoDb,
        public ?string $collectionName = 'appLog',
        public LogMessageLevelInterface $logLevel = LogLevelEnum::ERROR,
    ) {}

    /**
     * @param LogMessage $message
     *
     * @return void
     * @throws CoreDatabaseException
     */
    public function log(LogMessageInterface $message): void
    {
        if ($message->getLevel()->value() > $this->logLevel->value()) {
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
