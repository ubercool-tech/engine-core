<?php

namespace Engine\Core\App\Exception\Contract;

use Throwable;

interface ExceptionHandlerServiceInterface
{
    /**
     * @param Throwable $throwable
     *
     * @return void
     */
    public function handle(Throwable $throwable): void;
}
