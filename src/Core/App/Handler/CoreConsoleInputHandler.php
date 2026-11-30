<?php

namespace Engine\Core\App\Handler;

use Engine\Core\App\Contract\InputHandlerInterface;

class CoreConsoleInputHandler implements InputHandlerInterface
{
    public function readInput(): array
    {
        global $argv;
        $params = $argv;
        unset($params[0], $params[1]);

        return array_values($params);
    }
}
