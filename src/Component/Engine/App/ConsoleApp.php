<?php

namespace Engine\Component\Engine\App;

use Engine\App;
use Engine\Component\Engine\Abstract\AbstractConfig;
use Engine\Component\Engine\Dto\AppRouteDto;
use Engine\Component\Engine\Enum\ControllerTypeEnum;
use Engine\Component\Engine\Exception\Collection\CollectionIntegrityException;
use Engine\Component\Engine\Exception\Common\EngineException;
use Engine\Component\Helper\StringHelper;
use InvalidArgumentException;
use ReflectionException;

/**
 * Запуск скрипта из консоли
 * путь запуска имя_модуля/action_контроллера
 * Пример: php app moduleExample/name/example  ---> module\moduleExample\Controller\Console\nameController::actionExample
 */
class ConsoleApp extends App
{
    /**
     * @throws CollectionIntegrityException
     * @throws ReflectionException
     * @throws EngineException
     */
    public function __construct(
        AbstractConfig $config,
        string $appRootPath = '.'
    )
    {
        $route = $this->getRoute();

        if (!class_exists($route->moduleClassName)) {
            throw new EngineException('Module class ' . $route->moduleClassName . ' not found');
        }

        if (!class_exists($route->controllerClassName)) {
            throw new EngineException('Controller class ' . $route->controllerClassName . ' not found');
        }

        parent::__construct(
            config: $config,
            route: $route,
            appRootPath: $appRootPath,
        );

        /**
         * Запуск обработчика
         */
        $controller = parent::createObject('Module\\' . $route->moduleName . '\\Controller\\Console\\' . $route->controllerName);
        $controller->{$route->actionName}(...$this->getParams());
    }

    private function getParams(): array
    {
        global $argv;
        $params = $argv;
        unset($params[0], $params[1]);

        return array_values($params);
    }

    /**
     * @throws EngineException
     */
    private function getRoute(): AppRouteDto
    {
        global $argv;

        if (!isset($argv[1])) {
            throw new InvalidArgumentException('No params passed');
        }
        $routeArray = explode('/', $argv[1]);

        $controllerName = ucfirst($routeArray[1] ?? 'Default') . 'Controller';

        if (!isset($routeArray[0])) {
            throw new EngineException('Module name not passed as parameter');
        }
        $moduleName = ucfirst($routeArray[0]);
        $moduleClassName = 'Module\\' . $moduleName . '\\' . $moduleName . 'Module';
        $controllerClassName = 'Module\\' . $moduleName . '\\Controller\\' . ControllerTypeEnum::console->value . '\\'. $controllerName;

        $params = [
            'moduleName' =>$moduleName,
            'moduleClassName' => $moduleClassName,
            'controllerName' => $controllerName,
            'controllerClassName' => $controllerClassName,
            'controllerType' => ControllerTypeEnum::console
        ];

        $params['actionName'] = isset($routeArray[2])
            ? 'action' . StringHelper::kebabCaseToCamelCase($routeArray[2])
            : 'actionIndex';

        return new AppRouteDto(...$params);
    }
}
