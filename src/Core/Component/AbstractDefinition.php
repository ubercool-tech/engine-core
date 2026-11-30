<?php

namespace Engine\Core\Component;

use Engine\Core\App\AppDefinitionContext;
use Engine\Core\Component\Contract\DefinableInterface;

abstract class AbstractDefinition implements DefinableInterface
{
    abstract public static function getDefinitions(?AppDefinitionContext $context = null): ComponentDefinitionCollection;
}
