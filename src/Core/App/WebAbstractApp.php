<?php

namespace Engine\Core\App;

use Engine\Api\Enum\ContentTypeEnum;
use Engine\Api\Enum\RequestMethodEnum;
use Engine\Core\App\Contract\ExceptionHandlerInterface;
use Engine\Core\App\Contract\InputHandlerInterface;
use Engine\Core\App\Contract\OutputHandlerInterface;
use Engine\Core\App\Exception\ComponentResolveException;
use Engine\Core\App\Exception\CoreException;
use Engine\Core\App\Handler\CoreExceptionHandler;
use Engine\Core\App\Handler\CoreHttpInputHandler;
use Engine\Core\App\Handler\CoreHttpOutputHandler;
use Engine\Core\Collection\Exception\CollectionIntegrityException;
use Engine\Core\Collection\Exception\CollectionTypeException;
use Engine\Core\Config\AbstractConfig;
use Engine\Core\Config\Configurable;
use Engine\Core\Dto\WebAppRequestDto;
use Engine\Core\Enum\ControllerTypeEnum;
use Engine\Core\Http\NotAllowedHttpException;
use Engine\Core\Http\NotFoundHttpException;
use Engine\Core\Http\UnauthorizedHttpException;
use Engine\Core\Route\AppRoute;
use Engine\Database\Exception\DataNotFoundException;
use Engine\Helper\StringHelper;
use Engine\Logger\Enum\LogLevelEnum;
use Engine\Logger\Structure\LogMessage;
use Engine\Trait\DebugTrait;
use JetBrains\PhpStorm\NoReturn;
use ReflectionException;
use ReflectionMethod;
use ReflectionNamedType;
use Throwable;

class WebAbstractApp extends AbstractApp
{
    use DebugTrait;

    public WebAppRequestDto $request;

    /**
     * @param AbstractConfig $config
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
        protected AbstractConfig $config,
        public string $appRootPath,
        public ?AppRoute $route = null,
        public readonly bool $debugMode = false,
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
            try {
                $this->outputResponse(
                    $controller->{$route->actionName}(
                        ...$params
                    )
                );
            } catch (Throwable $e) {
                $this->handleException($e);
            }

            $this->logger->log(
                new LogMessage(
                    message: 'Web exception occurred',
                    class: $controller::class,
                    messageLevel: LogLevelEnum::ERROR,
                    extraData: [
                        'route' => $this->route,
                        'params' => $params,
                    ]
                )
            );

        } catch (NotAllowedHttpException) {
            $this->throwNotAllowedError();
        } catch (NotFoundHttpException|DataNotFoundException) {
            $this->throwNotFoundError();
        } catch (UnauthorizedHttpException) {
            $this->throwUnauthorizedError();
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
        if ($this->isComponentConfigured(InputHandlerInterface::class)) {
            $this->configureComponent(
                new Configurable(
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
     * @throws NotAllowedHttpException
     */
    protected function getRoute(): AppRoute
    {
        $routeWithGetParams = explode('?', $_SERVER['REQUEST_URI']);
        $routeArray = explode('/', $routeWithGetParams[0]);
        $controllerTypeName = ucfirst($routeArray[1]);
        try {
            $controllerType = ControllerTypeEnum::{strtolower($routeArray[1])};
        } catch (Throwable) {
            throw new NotAllowedHttpException();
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

    #[NoReturn]
    protected function throwNotFoundError(): void
    {
        header('HTTP/1.0 404 Not Found', true, 404);
        die();
    }

    #[NoReturn]
    protected function throwUnauthorizedError(): void
    {
        header('HTTP/1.0 403 Unauthorized', true, 403);
        die();
    }

    #[NoReturn]
    protected function throwNotAllowedError(): void
    {
        header('HTTP/1.0 401 Not Allowed', true, 401);
        die();
    }

    /**
     * @throws CoreException
     * @throws ComponentResolveException
     */
    protected function outputResponse(mixed $response): void
    {
        if ($this->isComponentConfigured(OutputHandlerInterface::class)) {
            $this->configureComponent(
                new Configurable(
                    class: CoreHttpOutputHandler::class,
                    interface: OutputHandlerInterface::class
                )
            );
        }

        $this
            ->getComponent(OutputHandlerInterface::class)
            ->handleException(
                $response
            );
    }

    /**
     * @param Throwable $exception
     *
     * @return void
     *
     * @throws ComponentResolveException
     * @throws CoreException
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
            ->getComponent(OutputHandlerInterface::class)
            ->handleException(
                $exception
            );
    }
}
