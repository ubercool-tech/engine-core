<?php

namespace Engine\Core\Component\Contract;

use Engine\Core\App\AppDefinitionContext;
use Engine\Core\Component\ComponentDefinitionCollection;

interface DefinableInterface
{
    public static function getDefinitions(?AppDefinitionContext $context = null): ComponentDefinitionCollection;
}
