<?php

namespace Engine\Core\Component;

use Engine\Core\Component\Contract\DefinableInterface;

abstract class AbstractDefinition implements DefinableInterface
{
    /**
     * @return ComponentDefinitionCollection
     */
    abstract static public function getDefinitions(): ComponentDefinitionCollection;
}
