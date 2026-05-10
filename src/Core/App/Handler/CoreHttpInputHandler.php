<?php

namespace Engine\Core\App\Handler;

use Engine\Core\App\Contract\InputHandlerInterface;

class CoreHttpInputHandler implements InputHandlerInterface
{
    public function readInput(): array
    {
        $uriParams = explode('/', $_SERVER['REQUEST_URI']);
        /**
         * Delete system params in URI
         */
        unset($uriParams[0], $uriParams[1], $uriParams[2], $uriParams[3], $uriParams[4]);

        return array_values($uriParams);
    }
}
