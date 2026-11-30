<?php

namespace Engine\Core\Route;

use Engine\Core\Controller\Contract\ControllerTypeInterface;

readonly class AppRoute
{
    public function __construct(
        public string $moduleName,
        public string $controllerClassName,
        public string $moduleClassName,
        public ControllerTypeInterface $controllerType,
        public string $controllerName = 'DefaultController',
        public string $actionName = 'actionIndex',
        public ?string $viewPath = null,
    ) {
    }
}
