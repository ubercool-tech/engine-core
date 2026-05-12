<?php

namespace Engine\Core\App;

use Engine\Api\Enum\ContentTypeEnum;
use Engine\Api\Enum\RequestMethodEnum;
use Engine\Core\App\Contract\InputHandlerInterface;
use Engine\Core\App\Contract\OutputHandlerInterface;
use Engine\Core\App\Exception\ComponentResolveException;
use Engine\Core\App\Exception\CoreException;
use Engine\Core\App\Handler\CoreHttpInputHandler;
use Engine\Core\App\Handler\CoreHttpOutputHandler;
use Engine\Core\Collection\Exception\CollectionIntegrityException;
use Engine\Core\Collection\Exception\CollectionTypeException;
use Engine\Core\Component\AbstractDefinition;
use Engine\Core\Component\ComponentDefinition;
use Engine\Core\Controller\Enum\ControllerTypeEnum;
use Engine\Core\Dto\WebAppRequestDto;
use Engine\Core\Http\Exception\InvalidRouteHttpException;
use Engine\Core\Http\Exception\NotFoundHttpException;
use Engine\Core\Route\AppRoute;
use Engine\Helper\StringHelper;
use Engine\Trait\DebugTrait;
use ReflectionException;
use ReflectionMethod;
use ReflectionNamedType;
use Throwable;

class WebApp extends AbstractApp
{
    use DebugTrait;

    public WebAppRequestDto $request;

    /**
     * @param AbstractDefinition $config
     * @param string $appRootPath
     * @param AppRoute|null $route
     * @param bool $debugMode
     * @throws CollectionIntegrityException
     * @throws CollectionTypeException
     * @throws CoreException
     * @throws ComponentResolveException
     * @throws ReflectionException
     */
    public function __construct(
        protected AbstractDefinition $config,
        public string $appRootPath,
        public ?AppRoute $route = null,
        public bool $debugMode = false,
    ) {
        try {
            $route = $route ?? $this->getRoute();

            $contentType = ContentTypeEnum::undefined;
            $requestMethod = RequestMethodEnum::{$_SERVER['REQUEST_METHOD']};

            if ($_SERVER['CONTENT_TYPE'] ?? false) {
                foreach (ContentTypeEnum::cases() as $contentTypeEnum) {
                    if (str_contains($_SERVER['CONTENT_TYPE'], $contentTypeEnum->value)) {
                        $contentType = $contentTypeEnum;
                    }
                }
            }

            $this->request = new WebAppRequestDto(
                method: $requestMethod,
                contentType: $contentType,
                post: array_filter($_POST),
                get: $_GET,
                cookie: $_COOKIE,
                files: $_FILES,
                decodedJson: $contentType === ContentTypeEnum::json && $requestMethod === RequestMethodEnum::POST
                    ? json_decode(file_get_contents('php://input'), true)
                    : null
            );

            if (session_status() !== PHP_SESSION_ACTIVE) {
                session_start();
            }

            if (isset($_GET['dbg'])) {
                $this->d(
                    [
                        'request' => $this->request,
                        'route' => $route,
                        'controllerExists' => class_exists($route->controllerClassName),
                        'moduleExists' => class_exists($route->moduleClassName),
                        'session' => $_SESSION,
                    ]
                );
            }

            parent::__construct(
                config: $config,
                appRootPath: $this->appRootPath,
                route: $route,
                debugMode: $debugMode,
            );

            /**
             * Running controller action
             */
            if ($route->controllerClassName === null || !class_exists($route->controllerClassName)) {
                throw new NotFoundHttpException();
            }

            $controller = self::getComponent($route->controllerClassName);
            if (!method_exists($controller, $route->actionName)) {
                throw new NotFoundHttpException();
            }

            $this->setComponent($this->request);
            $params = $this->getParams($controller, $this->route);
            $this->outputResponse(
                $controller->{$route->actionName}(
                    ...$params
                )
            );
        } catch (Throwable $exception) {
            $this->handleException($exception);
        }
    }

    /**
     * @param Object $controllerObject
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
                new ComponentDefinition(
                    class: CoreHttpInputHandler::class,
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
                $actionArguments[] = self::getComponent($type->getName());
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

        return $actionArguments;
    }

    /**
     * @throws InvalidRouteHttpException
     */
    protected function getRoute(): AppRoute
    {
        $routeWithGetParams = explode('?', $_SERVER['REQUEST_URI']);
        $routeArray = explode('/', $routeWithGetParams[0]);
        $controllerTypeName = ucfirst($routeArray[1]);
        try {
            $controllerType = ControllerTypeEnum::{strtolower($routeArray[1])};
        } catch (Throwable $e) {
            throw new InvalidRouteHttpException(previous: $e);
        }
        $controllerName = isset($routeArray[3]) ? ucfirst($routeArray[3]) . 'Controller' : null;
        $moduleName = isset($routeArray[2])
            ? ucfirst($routeArray[2])
            : null;
        $moduleClassName = 'Module\\' . $moduleName . '\\' . $moduleName . 'Module';
        $params = [
            'moduleName' => $moduleName,
            'moduleClassName' => $moduleClassName,
            'controllerType' => $controllerType,
            'controllerName' => $controllerName,
            'controllerClassName' => $controllerName
                ? 'Module\\' . $moduleName . '\\Controller\\' . $controllerTypeName . '\\' . $controllerName
                : null,
            'actionName' => isset($routeArray[4])
                ? 'action' . StringHelper::kebabCaseToCamelCase($routeArray[4])
                : 'actionIndex',
        ];

        if ($params['controllerType'] === ControllerTypeEnum::view->name && isset($routeArray[3])) {
            $params['viewPath'] = '.' . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR
                . 'module' . DIRECTORY_SEPARATOR
                . $routeArray[2] . DIRECTORY_SEPARATOR . ControllerTypeEnum::view->name . DIRECTORY_SEPARATOR
                . ucfirst($routeArray[3]) . '.php';
        }

        return new AppRoute(...$params);
    }

    /**
     * @throws CoreException
     * @throws ComponentResolveException
     */
    protected function outputResponse(mixed $response): void
    {
        if (!$this->isComponentConfigured(OutputHandlerInterface::class)) {
            $this->configureComponent(
                new ComponentDefinition(
                    class: CoreHttpOutputHandler::class,
                    interface: OutputHandlerInterface::class
                )
            );
        }

        $this
            ->getComponent(OutputHandlerInterface::class)
            ->outputResponse(
                $response
            );
    }
}
