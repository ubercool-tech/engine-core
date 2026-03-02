<?php

namespace Engine\Component\Engine\Dto;

use Engine\Component\Engine\Enum\ControllerTypeEnum;

readonly class AppRouteDto
{
    public function __construct(
        public string $moduleName,
        public string $controllerClassName,
        public string $moduleClassName,
        public ControllerTypeEnum $controllerType,
        public string $controllerName = 'DefaultController',
        public string $actionName = 'actionIndex',
        public ?string $viewPath = null,
    ) {
    }
}
