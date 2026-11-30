<?php

namespace Engine\Core\App;

use Engine\Api\Enum\ContentTypeEnum;
use Engine\Api\Enum\RequestMethodEnum;
use Engine\Core\App\Contract\InputHandlerInterface;
use Engine\Core\App\Contract\OutputHandlerInterface;
use Engine\Core\App\Exception\ComponentResolveException;
use Engine\Core\App\Exception\CoreException;
use Engine\Core\App\Exception\InvalidConfigurationException;
use Engine\Core\App\Handler\CoreHttpInputHandler;
use Engine\Core\App\Handler\CoreHttpOutputHandler;
use Engine\Core\Authorization\Contract\AuthorizableInterface;
use Engine\Core\Collection\Exception\CollectionIntegrityException;
use Engine\Core\Collection\Exception\CollectionTypeException;
use Engine\Core\Component\AbstractDefinition;
use Engine\Core\Component\ComponentDefinition;
use Engine\Core\Controller\Enum\ControllerTypeEnum;
use Engine\Core\Dto\NameValueDto;
use Engine\Core\Dto\NameValueDtoCollection;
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
     * @throws CollectionIntegrityException
     * @throws CollectionTypeException
     * @throws CoreException
     * @throws ComponentResolveException
     * @throws InvalidConfigurationException
     * @throws ReflectionException
     */
    public function __construct(
        protected AbstractDefinition $config,
        public string $appRootPath,
        public ?AppRoute $route = null,
        public bool $debugMode = false,
    )
    {
        if ($appRootPath === '' || str_ends_with($appRootPath, DIRECTORY_SEPARATOR)) {
            throw new InvalidConfigurationException(
                'appRootPath must not be empty and must not end with directory separator'
            );
        }

        try {
            $route = $route ?? $this->getRoute();
            if (
                $route->controllerType !== ControllerTypeEnum::view
                && $route->controllerType !== ControllerTypeEnum::rest
            ) {
                throw new InvalidRouteHttpException();
            }

            $requestMethod = RequestMethodEnum::{$_SERVER['REQUEST_METHOD']};

            $headers = $this->getHeaders();

            $contentTypeHeader = $headers->getElementBy('name', 'content-type')?->value;
            $contentType = ContentTypeEnum::undefined;
            if ($contentTypeHeader) {
                foreach (ContentTypeEnum::cases() as $contentTypeEnum) {
                    if (str_contains($contentTypeHeader, $contentTypeEnum->value)) {
                        $contentType = $contentTypeEnum;
                        break;
                    }
                }
            }

            $decodedJson = $contentType === ContentTypeEnum::json
                ? json_decode((string) file_get_contents('php://input'), true)
                : null;

            $this->request = new WebAppRequestDto(
                method: $requestMethod,
                contentType: $contentType,
                headers: $headers,
                post: $_POST,
                get: $_GET,
                cookie: $_COOKIE,
                files: $_FILES,
                routeUrl: $this->getRouteUrl(),
                decodedJson: is_array($decodedJson) ? $decodedJson : null,
            );

            if (session_status() !== PHP_SESSION_ACTIVE) {
                session_start();
            }

            /**
             * App build
             */
            parent::__construct(
                config: $config,
                appRootPath: $this->appRootPath,
                route: $route,
                debugMode: $debugMode,
            );

            if ($route->controllerClassName === null || !class_exists($route->controllerClassName)) {
                throw new NotFoundHttpException();
            }

            $controller = self::getComponent($route->controllerClassName);

            /**
             * Action existence check
             */
            if (!method_exists($controller, $route->actionName)) {
                throw new NotFoundHttpException();
            }

            $this->setComponent($this->request);

            $this->request->actionParams = $this->getParams($controller, $this->route);
            /**
             * Authorization
             */
            if ($controller instanceof AuthorizableInterface) {
                $controller
                    ->getAuthorizationStrategy()
                    ->authorize($this->request);
            }

            /**
             * Running controller action
             */
            $this->outputResponse(
                $controller->{$route->actionName}(
                    ...$this->request->actionParams
                )
            );
        } catch (Throwable $exception) {
            $this->handleException($exception);
        }
    }

    /**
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
        $routeArray = explode('/', $this->getRouteUrl());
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

    protected function getRouteUrl(): string
    {
        return parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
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

    /**
     * @throws CollectionIntegrityException
     * @throws CollectionTypeException
     */
    protected function getHeaders(): NameValueDtoCollection
    {
        $headers = new NameValueDtoCollection();

        foreach ($_SERVER as $key => $value) {
            if (str_starts_with($key, 'HTTP_')) {
                $name = substr($key, 5);
            } elseif (in_array($key, ['CONTENT_TYPE', 'CONTENT_LENGTH'], true)) {
                $name = $key;
            } else {
                continue;
            }

            $headers = $headers->mergeWith(
                new NameValueDtoCollection(
                    new NameValueDto(
                        name: strtolower(str_replace('_', '-', $name)),
                        value:  $value
                    )
                )
            );
        }

        return $headers;
    }
}
