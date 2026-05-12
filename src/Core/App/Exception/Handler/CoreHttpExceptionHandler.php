<?php

namespace Engine\Core\App\Exception\Handler;

use Engine\Core\App\Contract\ExceptionHandlerInterface;
use Engine\Core\Http\Contract\CoreHttpExceptionInterface;
use Engine\Helper\ObjectHelper;
use Throwable;

/**
 * @implements ExceptionHandlerInterface<CoreHttpExceptionInterface>
 */
final class CoreHttpExceptionHandler implements ExceptionHandlerInterface
{
    /**
     * @param Throwable $exception
     *
     * @return void
     */
    public function handle(Throwable $exception): void
    {
        assert($exception instanceof CoreHttpExceptionInterface);

        http_response_code($exception->getStatusCode());

        header('Content-Type: application/json');

        echo json_encode(
            ObjectHelper::getArrayWithSnakeCaseKeys($exception->getResponse()),
            JSON_UNESCAPED_UNICODE
        );
    }

    /**
     * @return string
     */
    public function getSupportedThrowable(): string
    {
        return CoreHttpExceptionInterface::class;
    }
}
