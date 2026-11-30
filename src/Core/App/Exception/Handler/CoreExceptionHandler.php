<?php

namespace Engine\Core\App\Exception\Handler;

use Engine\Core\App\Contract\ExceptionHandlerInterface;
use Engine\Core\App\Exception\CoreException;
use Engine\Logger\Contract\LoggerInterface;
use Engine\Logger\Enum\LogLevelEnum;
use Engine\Logger\Structure\LogMessage;
use Throwable;

final class CoreExceptionHandler implements ExceptionHandlerInterface
{
    public function __construct(
        private ?LoggerInterface $logger = null
    ) {}
    /**
     * @return string
     */
    public function getSupportedThrowable(): string
    {
        return CoreException::class;
    }

    /**
     * @throws Throwable
     */
    public function handle(Throwable|CoreException $exception): void
    {
        $this->logger?->log(
            new LogMessage(
                message: 'Exception occurred',
                sourceClass: $exception->sourceClass ?? null,
                level: LogLevelEnum::ERROR,
                throwable: $exception,
                dataBag: $exception->getContext() ?? null
            )
        );

        if (PHP_SAPI !== 'cli') {
            http_response_code(500);
        }

        throw $exception;
    }
}
