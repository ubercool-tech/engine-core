<?php

namespace Engine\Component\Trait;

trait DebugTrait
{
    public function d(mixed $var) {
        echo "<pre>";
        var_dump($var);
        die();
    }
}