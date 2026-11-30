<?php

namespace Engine\Core\App\Exception\Handler;

use Engine\Core\App\Contract\ExceptionHandlerInterface;
use Engine\Core\Http\Contract\CoreHttpExceptionInterface;
use Throwable;

/**
 * @implements ExceptionHandlerInterface<CoreHttpExceptionInterface>
 */
final class CoreHttpExceptionHandler implements ExceptionHandlerInterface
{
    /**
     * @return string
     */
    public function getSupportedThrowable(): string
    {
        return CoreHttpExceptionInterface::class;
    }

    /**
     * @param Throwable|CoreHttpExceptionInterface $exception
     *
     * @return void
     */
    public function handle(Throwable|CoreHttpExceptionInterface $exception): void
    {
        assert($exception instanceof CoreHttpExceptionInterface);

        http_response_code($exception->getStatusCode());

        foreach ($exception->getHeaders() as $header) {
            header($header->name . ': ' . $header->value);
        }

        echo $exception->getMessage();
    }
}
