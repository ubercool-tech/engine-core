<?php

namespace Engine\Component\Logger\Interface;

use Engine\Component\Logger\Dto\LogMessage;

interface LoggerInterface
{
    /**
     * @param LogMessage $message
     *
     * @return void
     */
    public function log(LogMessage $message): void;
}