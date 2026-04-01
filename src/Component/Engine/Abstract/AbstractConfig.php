<?php

namespace Engine\Component\Engine\Abstract;

use Engine\Component\Engine\Dto\ConfigurableDtoCollection;

abstract class AbstractConfig
{
    /**
     * @return ConfigurableDtoCollection
     */
    abstract public function getConfig(): ConfigurableDtoCollection;
}
