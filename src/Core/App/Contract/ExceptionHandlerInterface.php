<?php

namespace Engine\Core\App\Contract;

use Throwable;

interface ExceptionHandlerInterface
{
    /**
     * @return class-string<Throwable>
     */
    public function getSupportedThrowable(): string;

    /**
     * @param Throwable $exception
     *
     * @return void
     */
    public function handle(Throwable $exception): void;
}
