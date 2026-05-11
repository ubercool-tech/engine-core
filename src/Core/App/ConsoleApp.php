<?php

namespace Engine\Core\App;

use Engine\Core\App\Contract\ExceptionHandlerInterface;
use Engine\Core\App\Contract\InputHandlerInterface;
use Engine\Core\App\Contract\OutputHandlerInterface;
use Engine\Core\App\Exception\ComponentResolveException;
use Engine\Core\App\Exception\CoreException;
use Engine\Core\App\Handler\CoreConsoleInputHandler;
use Engine\Core\App\Handler\CoreConsoleOutputHandler;
use Engine\Core\App\Handler\CoreExceptionHandler;
use Engine\Core\Collection\Exception\CollectionIntegrityException;
use Engine\Core\Collection\Exception\CollectionTypeException;
use Engine\Core\Config\AbstractConfig;
use Engine\Core\Config\Configurable;
use Engine\Core\Enum\ControllerTypeEnum;
use Engine\Core\Route\AppRoute;
use Engine\Helper\StringHelper;
use Engine\Trait\DebugTrait;
use InvalidArgumentException;
use ReflectionException;
use ReflectionMethod;
use ReflectionNamedType;
use Throwable;

/**
 * Run action from console controller
 *
 * Example: php app some-module-example/controller-name/example param otherParam
 *    ---> SomeModuleExample\Controller\Console\ControllerName::ActionExample($param, $otherParam)
 */
class ConsoleApp extends AbstractApp
{
    use DebugTrait;

    /**
     * @param AbstractConfig $config
     * @param string $appRootPath
     * @param bool $debugMode
     *
     * @throws CollectionIntegrityException
     * @throws ComponentResolveException
     * @throws CoreException
     */
    public function __construct(
        AbstractConfig $config,
        string $appRootPath = '.',
        bool $debugMode = false,
    )
    {
        $route = $this->getRoute();

        if (!class_exists($route->moduleClassName)) {
            throw new CoreException('Module class ' . $route->moduleClassName . ' not found');
        }

        if (!class_exists($route->controllerClassName)) {
            throw new CoreException('Controller class ' . $route->controllerClassName . ' not found');
        }

        parent::__construct(
            config: $config,
            appRootPath: $appRootPath,
            route: $route,
            debugMode: $debugMode,
        );

        /**
         * Run controller action
         */
        $controller = $this->getComponent(
            'Module\\' . $route->moduleName . '\\Controller\\Console\\' . $route->controllerName
        );
        try {
            $this->outputResponse(
                $controller->{$route->actionName}(...$this->getParams($controller, $route))
            );
        } catch (Throwable $e) {
            $this->configureComponent(
                new Configurable(
                    class: CoreConsoleOutputHandler::class,
                    interface: OutputHandlerInterface::class,
                )
            );
            $this->handleException($e);
        }
    }

    /**
     * @param object $controllerObject
     * @param AppRoute $route
     *
     * @return array
     *
     * @throws CollectionIntegrityException
     * @throws CollectionTypeException
     * @throws CoreException
     * @throws ReflectionException
     */
    protected function getParams(Object $controllerObject, AppRoute $route): array
    {
        if (!$this->isComponentConfigured(InputHandlerInterface::class)) {
            $this->configureComponent(
                new Configurable(
                    class: CoreConsoleInputHandler::class,
                    interface: InputHandlerInterface::class
                )
            );
        }

        $variadicArguments = $this
            ->getComponent(InputHandlerInterface::class)
            ->readInput();
        $actionArguments = [];

        $reflectionMethod = new ReflectionMethod($controllerObject, $route->actionName);

        foreach ($reflectionMethod->getParameters() as $parameter) {
            $type = $parameter->getType();

            if (
                $type instanceof ReflectionNamedType
                && !$type->isBuiltin()
            ) {
                $actionArguments[] = $this->getComponent($type->getName());
                continue;
            }

            if ($parameter->isVariadic()) {
                $actionArguments = [
                    ...$actionArguments,
                    ...$variadicArguments,
                ];

                break;
            }

            if ($variadicArguments !== []) {
                $actionArguments[] = array_shift($variadicArguments);
            }
        }

        return array_values($actionArguments);
    }

    /**
     * @throws CoreException
     */
    protected function getRoute(): AppRoute
    {
        global $argv;

        if (!isset($argv[1])) {
            throw new InvalidArgumentException('Please provide a controller path to run');
        }
        $routeArray = explode('/', $argv[1]);

        $controllerName = (
            isset($routeArray[1])
                ? StringHelper::kebabCaseToCamelCase($routeArray[1])
                : 'Default'
            ) . 'Controller';

        if (!isset($routeArray[0])) {
            throw new CoreException('Module name is required');
        }
        $moduleName = StringHelper::kebabCaseToCamelCase($routeArray[0]);
        $moduleClassName = 'Module\\' . $moduleName . '\\' . $moduleName . 'Module';
        $controllerClassName = 'Module\\' . $moduleName . '\\Controller\\' . ControllerTypeEnum::console->value
            . '\\'. $controllerName;

        $params = [
            'moduleName' => $moduleName,
            'moduleClassName' => $moduleClassName,
            'controllerName' => $controllerName,
            'controllerClassName' => $controllerClassName,
            'controllerType' => ControllerTypeEnum::console
        ];

        $params['actionName'] = isset($routeArray[2])
            ? 'action' . StringHelper::kebabCaseToCamelCase($routeArray[2])
            : 'actionIndex';

        return new AppRoute(...$params);
    }

    /**
     * @param mixed $response
     *
     * @return void
     *
     * @throws ComponentResolveException
     * @throws CoreException
     */
    protected function outputResponse(mixed $response): void
    {
        if (!$this->isComponentConfigured(OutputHandlerInterface::class)) {
            $this->configureComponent(
                new Configurable(
                    class: CoreConsoleOutputHandler::class,
                    interface: ExceptionHandlerInterface::class
                )
            );
        }

        $this
            ->getComponent(OutputHandlerInterface::class)
            ->outputResponse($response);
    }

    /**
     * @param Throwable $exception
     *
     * @return void
     *
     * @throws ComponentResolveException|CoreException
     */
    protected function handleException(Throwable $exception): void
    {
        if (!$this->isComponentConfigured(ExceptionHandlerInterface::class)) {
            $this->configureComponent(
                new Configurable(
                    class: CoreExceptionHandler::class,
                    interface: ExceptionHandlerInterface::class
                )
            );
        }

        $this
            ->getComponent(ExceptionHandlerInterface::class)
            ->handleException(
                $exception
            );
    }
}
