<?php

namespace Engine\Core\App\Exception\Service;

use Engine\Core\App\Contract\ExceptionHandlerInterface;
use Engine\Core\App\Exception\Contract\ExceptionHandlerServiceInterface;
use Throwable;

final class CoreExceptionHandlerService implements ExceptionHandlerServiceInterface
{
    /**
     * @var ExceptionHandlerInterface[]
     */
    private array $handlerRegistry = [];

    /**
     * @param ExceptionHandlerInterface ...$handlers
     */
    public function __construct(
        ExceptionHandlerInterface ...$handlers
    ) {
        foreach ($handlers as $handler) {
            $this->handlerRegistry[$handler->getSupportedThrowable()] = $handler;
        }
    }

    /**
     * @param Throwable $throwable
     *
     * @return void
     *
     * @throws Throwable
     */
    public function handle(Throwable $throwable): void
    {
        $this->resolveHandler($throwable)->handle($throwable);
    }

    /**
     * @param Throwable $throwable
     *
     * @return ExceptionHandlerInterface
     * @throws Throwable
     */
    private function resolveHandler(Throwable $throwable): ExceptionHandlerInterface
    {
        $bestHandler = null;
        $bestDepth = -1;

        foreach ($this->handlerRegistry as $handlerClass => $handler) {

            if (!$throwable instanceof $handlerClass) {
                continue;
            }

            $depth = $this->getInheritanceDepth(
                $throwable::class,
                $handlerClass
            );

            if ($depth > $bestDepth) {
                $bestDepth = $depth;
                $bestHandler = $handler;
            }
        }

        if ($bestHandler === null) {
            throw $throwable;
        }

        return $bestHandler;
    }

    /**
     * @param string $throwableClass
     * @param string $supportedClass
     *
     * @return int
     */
    private function getInheritanceDepth(
        string $throwableClass,
        string $supportedClass
    ): int {
        if ($throwableClass === $supportedClass) {
            return PHP_INT_MAX;
        }

        $depth = 0;

        $parents = class_parents($throwableClass);

        foreach ($parents as $parent) {

            $depth++;

            if ($parent === $supportedClass) {
                return $depth;
            }
        }

        if (in_array($supportedClass, class_implements($throwableClass), true)) {
            return 1000;
        }

        return -1;
    }
}
