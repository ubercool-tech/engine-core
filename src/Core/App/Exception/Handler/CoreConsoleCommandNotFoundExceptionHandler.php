<?php

namespace Engine\Core\App\Exception\Handler;

use Engine\Core\App\Contract\ExceptionHandlerInterface;
use Engine\Core\App\Exception\ConsoleCommandNotFoundException;
use Symfony\Component\Console\Input\ArgvInput;
use Symfony\Component\Console\Output\ConsoleOutput;
use Symfony\Component\Console\Style\SymfonyStyle;
use Throwable;

final class CoreConsoleCommandNotFoundExceptionHandler implements ExceptionHandlerInterface
{
    /**
     * @return class-string<Throwable>
     */
    public function getSupportedThrowable(): string
    {
        return ConsoleCommandNotFoundException::class;
    }

    /**
     * @param Throwable $exception
     *
     * @return void
     *
     * @throws Throwable
     */
    public function handle(Throwable $exception): void
    {
        if (!$exception instanceof ConsoleCommandNotFoundException) {
            throw $exception;
        }

        $console = new SymfonyStyle(
            new ArgvInput(),
            new ConsoleOutput(),
        );

        $console->error(
            $exception->commandName === null
                ? 'Command name is required.'
                : 'Command "' . $exception->commandName . '" was not found.'
        );

        if ($exception->availableCommands === []) {
            $console->warning('No console commands found.');

            return;
        }

        $console->section('Available commands');
        $console->listing($exception->availableCommands);
    }
}
