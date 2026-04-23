<?php

namespace Engine\Component\Engine\App;

use Engine\App;
use Engine\Component\Api\Enum\ContentTypeEnum;
use Engine\Component\Api\Enum\RequestMethodEnum;
use Engine\Component\Api\Enum\ResponseCodeEnum;
use Engine\Component\Db\Exception\DataNotFoundException;
use Engine\Component\Engine\Abstract\AbstractCollection;
use Engine\Component\Engine\Abstract\AbstractConfig;
use Engine\Component\Engine\Dto\AppRouteDto;
use Engine\Component\Engine\Dto\WebAppRequestDto;
use Engine\Component\Engine\Dto\WebAppResponseDto;
use Engine\Component\Engine\Enum\ControllerTypeEnum;
use Engine\Component\Engine\Exception\Collection\CollectionIntegrityException;
use Engine\Component\Engine\Exception\Collection\CollectionTypeException;
use Engine\Component\Engine\Exception\Common\EngineException;
use Engine\Component\Engine\Exception\Http\NotAllowedHttpException;
use Engine\Component\Engine\Exception\Http\NotFoundHttpException;
use Engine\Component\Engine\Exception\Http\UnauthorizedHttpException;
use Engine\Component\Helper\StringHelper;
use JetBrains\PhpStorm\NoReturn;
use ReflectionException;
use ReflectionMethod;
use ReflectionNamedType;
use Throwable;

class WebApp extends App
{
    public WebAppRequestDto $request;

    /**
     * @param AbstractConfig $config
     * @param string $appRootPath
     * @param AppRouteDto|null $route
     *
     * @throws CollectionIntegrityException
     * @throws ReflectionException|EngineException|CollectionTypeException
     */
    public function __construct(
        protected AbstractConfig $config,
        public string $appRootPath,
        public ?AppRouteDto $route = null,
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
            );


            /**
             * Запуск обработчика
             */
            if ($route->controllerClassName === null || !class_exists($route->controllerClassName)) {
                throw new NotFoundHttpException();
            }

            $controller = self::createObject($route->controllerClassName);
            if (!method_exists($controller, $route->actionName)) {
                throw new NotFoundHttpException();
            }

            $this->setComponent($this->request);
            $this->returnResponse(
                $controller->{$route->actionName}(
                    ...$this->getParams($controller, $this->route)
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
     * @param AppRouteDto $route
     *
     * @return array
     *
     * @throws CollectionIntegrityException
     * @throws CollectionTypeException
     * @throws EngineException
     * @throws ReflectionException
     */
    protected function getParams(Object $controllerObject, AppRouteDto $route): array
    {
        $uriParams = explode('/', $_SERVER['REQUEST_URI']);
        /**
         * Delete system params in URI
         */
        unset($uriParams[0], $uriParams[1], $uriParams[2], $uriParams[3], $uriParams[4]);

        $variadicArguments = array_values($uriParams);
        $actionArguments = [];

        $reflectionMethod = new ReflectionMethod($controllerObject, $route->actionName);

        foreach ($reflectionMethod->getParameters() as $parameter) {
            $type = $parameter->getType();

            if (
                $type instanceof ReflectionNamedType
                && !$type->isBuiltin()
            ) {
                $actionArguments[] = self::createObject($type->getName());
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
    protected function getRoute(): AppRouteDto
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

        return new AppRouteDto(...$params);
    }

    /**
     * @param mixed $response
     *
     * @return void
     */
    private function returnResponse(mixed $response): void
    {
        if ($response instanceof WebAppResponseDto) {
            if ($response->redirectPath) {
                header('Location: ' . $response->redirectPath);
            }
            if ($response->code !== ResponseCodeEnum::OK->value) {
                header('HTTP/1.0 ' . $response->code, true, $response->code);
            }

            if (is_array($response->body) || is_object($response->body)) {
                $response = $response->body;
            }
        }

        if (is_array($response) || is_object($response)) {
            header('Content-type: application/json');
            if (is_object($response)) {
                $response = $this->objectToArray($response);
            }
            echo json_encode($response, JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * @param Object $collection
     *
     * @return array
     */
    protected function objectToArray(Object $collection): array
    {
        $array = [];
        foreach ($collection as $key => $element) {
            if (gettype($element) === 'array') {
                $array[$key] = $element;
            } elseif ($element instanceof AbstractCollection) {
                $array[$key] = $this->collectionToArray($element);
            } elseif (is_object($element)) {
                $array[$key] = (array) $element;
            } else {
                $array[$key] = $element;
            }
        }

        return $array;
    }

    /**
     * @param AbstractCollection $collection
     *
     * @return array
     */
    protected function collectionToArray(AbstractCollection $collection): array
    {
        $result = [];
        $elements = $collection->getElements();
        foreach ($elements as $key => $element) {
            if ($element instanceof AbstractCollection) {
                $result[$key] = $this->collectionToArray($element);
            } else {
                $result[$key] = $element;
            }
        }

        return $result;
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
}
