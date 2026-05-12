<?php

namespace Engine\Core\App\Exception\Handler;

use Engine\Core\App\Contract\ExceptionHandlerInterface;
use Engine\Core\Http\Contract\CoreHttpExceptionInterface;
use Engine\Helper\ObjectHelper;
use Throwable;

final class CoreExceptionHandler implements ExceptionHandlerInterface
{
    /**
     * @return string
     */
    public function getSupportedThrowable(): string
    {
        return CoreHttpExceptionInterface::class;
    }

    /**
     * @throws Throwable
     */
    public function handle(Throwable $exception): void
    {
        http_response_code($exception->getStatusCode());

        header('Content-Type: application/json');

        echo json_encode(
            ObjectHelper::getArrayWithSnakeCaseKeys($exception->getResponse()),
            JSON_UNESCAPED_UNICODE
        );
    }
}
