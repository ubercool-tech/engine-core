<?php

namespace Engine\Core\App;

use Engine\Core\Component\AbstractDefinition;
use Engine\Core\Route\AppRoute;

readonly class AppDefinitionContext
{
    public function __construct(
        public ?AppRoute $route,
        public bool $debugMode,
        public string $appRootPath,
        public AbstractDefinition $config,
    ) {}
}
