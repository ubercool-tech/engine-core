<?php

namespace Engine\Logger\Contract;

use Engine\Logger\Structure\LogMessage;

interface LoggerInterface
{
    /**
     * @param LogMessage $message
     *
     * @return void
     */
    public function log(LogMessage $message): void;
}