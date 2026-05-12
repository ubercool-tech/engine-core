<?php

namespace Engine\Core\Component;

abstract class AbstractDefinition
{
    /**
     * @return ComponentDefinitionCollection
     */
    abstract public function getConfig(): ComponentDefinitionCollection;
}
