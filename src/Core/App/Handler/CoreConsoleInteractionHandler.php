<?php

namespace Engine\Core\App\Handler;

use Engine\Core\App\Contract\InteractionHandlerInterface;
use Symfony\Component\Console\Input\ArgvInput;
use Symfony\Component\Console\Output\ConsoleOutput;
use Symfony\Component\Console\Style\SymfonyStyle;

class CoreConsoleInteractionHandler implements InteractionHandlerInterface
{
    protected SymfonyStyle $io;

    public function __construct()
    {
        $this->io = new SymfonyStyle(
            new ArgvInput(),
            new ConsoleOutput(),
        );
    }

    /**
     * @param string $message
     *
     * @return bool
     */
    public function confirm(string $message): bool
    {
        return $this->io->confirm($message, false);
    }

    /**
     * @param string $question
     *
     * @return string
     */
    public function ask(string $question): string
    {
        return $this->io->ask($question);
    }
}
