<?php

namespace Engine\Component\Logger;

use Engine\App;
use Engine\Component\Logger\Dto\LogMessage;
use Engine\Component\Logger\Enum\LogLevelEnum;
use Engine\Component\Logger\Interface\LoggerInterface;
use Module\Common\Helper\ObjectHelper;

class MongoDbLogger implements LoggerInterface
{
    public function __construct(
        public string $logLevel,
    ) {}

    /**
     * @param LogMessage $message
     *
     * @return void
     */
    public function log(LogMessage $message): void
    {
        if ($message->messageLevel->value > LogLevelEnum::{$this->logLevel}->value) {
            return;
        }

        App::$instance
            ->mongodb
            ->insert(
                'appLog',
                ObjectHelper::convertValueDatesToString(
                    ObjectHelper::getAsArray($message)
                ),
            );
    }
}
