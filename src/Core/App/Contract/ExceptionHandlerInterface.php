<?php

namespace Engine\Core\App\Contract;

use Throwable;

interface ExceptionHandlerInterface
{
    public function handleException(Throwable $throwable): void;
}
