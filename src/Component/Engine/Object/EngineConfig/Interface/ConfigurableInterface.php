<?php

namespace Engine\Component\Engine\Object\EngineConfig\Interface;

use Engine\Component\Engine\Dto\ConfigurableDtoCollection;

interface ConfigurableInterface
{
    /**
     * @return ConfigurableDtoCollection
     */
    public static function getConfig(): ConfigurableDtoCollection;
}
