<?php

namespace Engine\Component\Engine\Interface;

use Engine\Component\Engine\Dto\ConfigurableDtoCollection;

interface ConfigurableInterface
{
    public static function getConfig(): ConfigurableDtoCollection;
}
