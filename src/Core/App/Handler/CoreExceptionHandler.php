<?php

namespace Engine\Core\App\Handler;

use Engine\Core\App\Contract\ExceptionHandlerInterface;
use Throwable;

class CoreExceptionHandler implements ExceptionHandlerInterface
{
    /**
     * @throws Throwable
     */
    public function handleException(Throwable $throwable): void
    {
        throw $throwable;
    }
}
