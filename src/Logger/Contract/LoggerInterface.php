<?php

namespace Engine\Logger\Contract;

interface LoggerInterface
{
    /**
     * @param LogMessageInterface $message
     *
     * @return void
     */
    public function log(LogMessageInterface $message): void;
}