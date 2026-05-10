<?php

namespace Engine\Core\Config\Contract;

use Engine\Core\Config\ConfigurableCollection;

interface ConfigurableInterface
{
    /**
     * @return ConfigurableCollection
     */
    public static function getConfig(): ConfigurableCollection;
}
