<?php

namespace Engine\Core\Component\Contract;

use Engine\Core\Component\ComponentDefinitionCollection;

interface DefinableInterface
{
    /**
     * @return ComponentDefinitionCollection
     */
    public static function getDefinitions(): ComponentDefinitionCollection;
}
