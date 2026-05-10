<?php

namespace Engine\Trait;

use Engine\Core\App\ConsoleApp;
use JetBrains\PhpStorm\NoReturn;

trait DebugTrait
{
    /**
     * @param mixed $var
     *
     * @return void
     */
    #[NoReturn]
    public function d(mixed $var): void
    {
        $isConsole = $this instanceof ConsoleApp;

        if ($isConsole) {
            header('Content-type: text/html');
            echo "<pre>";
        }

        var_dump($var);

        if ($isConsole) {
            echo "</pre>";
        }
        die();
    }
}
