<?php

namespace Engine\Core\App\Handler;

use Engine\Core\App\Contract\OutputHandlerInterface;
use Symfony\Component\Console\Input\ArgvInput;
use Symfony\Component\Console\Output\ConsoleOutput;
use Symfony\Component\Console\Style\SymfonyStyle;

class CoreConsoleOutputHandler implements OutputHandlerInterface
{
    /**
     * @param mixed $response
     *
     * @return void
     */
    public function outputResponse(mixed $response): void
    {
        new SymfonyStyle(
            new ArgvInput(),
            new ConsoleOutput(),
        )->writeln(
            json_encode(
                $response,
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
            )
        );
    }
}
