<?php

namespace Engine\Core\App\Exception;

use Throwable;

class ConsoleCommandNotFoundException extends CoreException
{
    /**
     * @param string|null $commandName
     * @param string[] $availableCommands
     * @param Throwable|null $previous
     */
    public function __construct(
        public readonly ?string $commandName,
        public readonly array $availableCommands,
        ?Throwable $previous = null,
    )
    {
        parent::__construct(
            message: 'Command not found',
            previous: $previous,
            context: [
                'commandName' => $commandName,
                'availableCommands' => $availableCommands,
            ],
        );
    }
}
