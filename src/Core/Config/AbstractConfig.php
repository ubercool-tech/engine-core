<?php

namespace Engine\Core\Config;

abstract class AbstractConfig
{
    /**
     * @return ConfigurableCollection
     */
    abstract public function getConfig(): ConfigurableCollection;
}
