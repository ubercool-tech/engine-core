<?php

namespace Engine\Logger\Enum;

use Engine\Logger\Contract\LogMessageLevelInterface;

enum LogLevelEnum: int implements LogMessageLevelInterface
{
    case ERROR = 0;
    case INFO = 1;

    /**
     * @return int
     */
    public function value(): int
    {
        return $this->value;
    }

    /**
     * @return string
     */
    public function name(): string
    {
        return $this->name;
    }
}
