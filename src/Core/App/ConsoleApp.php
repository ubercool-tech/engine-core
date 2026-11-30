<?php

namespace Engine\Core\App;

use Engine\Core\App\Contract\InputHandlerInterface;
use Engine\Core\App\Contract\OutputHandlerInterface;
use Engine\Core\App\Exception\ComponentResolveException;
use Engine\Core\App\Exception\ConsoleCommandNotFoundException;
use Engine\Core\App\Exception\CoreException;
use Engine\Core\App\Exception\InvalidConfigurationException;
use Engine\Core\App\Handler\CoreConsoleInputHandler;
use Engine\Core\App\Handler\CoreConsoleOutputHandler;
use Engine\Core\Collection\Exception\CollectionIntegrityException;
use Engine\Core\Collection\Exception\CollectionTypeException;
use Engine\Core\Component\AbstractDefinition;
use Engine\Core\Component\ComponentDefinition;
use Engine\Core\Controller\Enum\ControllerTypeEnum;
use Engine\Core\Route\AppRoute;
use Engine\Helper\StringHelper;
use Engine\Trait\DebugTrait;
use FilesystemIterator;
use ReflectionException;
use ReflectionMethod;
use ReflectionNamedType;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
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
     * @param AbstractDefinition $config
     * @param string $appRootPath
     * @param bool $debugMode
     *
     * @throws CollectionIntegrityException
     * @throws ComponentResolveException
     * @throws CoreException
     * @throws InvalidConfigurationException
     */
    public function __construct(
        public AbstractDefinition $config,
        public string $appRootPath = '.',
        public bool $debugMode = false,
    )
    {
        if ($appRootPath === '' || str_ends_with($appRootPath, DIRECTORY_SEPARATOR)) {
            throw new InvalidConfigurationException(
                'appRootPath must not be empty and must not end with directory separator'
            );
        }

        try {
            $route = $this->getRoute();
        } catch (ConsoleCommandNotFoundException $exception) {
            parent::__construct(
                config: $config,
                appRootPath: $appRootPath,
                debugMode: $debugMode,
            );
            $this->handleException($exception);

            return;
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
        try {
            global $argv;

            if (
                !class_exists($route->moduleClassName)
                || !class_exists($route->controllerClassName)
            ) {
                throw new ConsoleCommandNotFoundException(
                    commandName: $argv[1] ?? null,
                    availableCommands: $this->getAvailableCommands(),
                );
            }

            $controller = $this->getComponent(
                'Module\\' . $route->moduleName . '\\Controller\\Console\\' . $route->controllerName
            );

            if (!method_exists($controller, $route->actionName)) {
                throw new ConsoleCommandNotFoundException(
                    commandName: $argv[1] ?? null,
                    availableCommands: $this->getAvailableCommands(),
                );
            }

            $this->outputResponse(
                $controller->{$route->actionName}(...$this->getParams($controller, $route))
            );
        } catch (ConsoleCommandNotFoundException $e) {
            $this->handleException($e);
        } catch (Throwable $e) {
            $this->configureComponent(
                new ComponentDefinition(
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
                new ComponentDefinition(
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
     * @throws ConsoleCommandNotFoundException
     */
    protected function getRoute(): AppRoute
    {
        global $argv;

        if (!isset($argv[1])) {
            throw new ConsoleCommandNotFoundException(
                commandName: null,
                availableCommands: $this->getAvailableCommands(),
            );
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
     * @return string[]
     */
    protected function getAvailableCommands(): array
    {
        $moduleDirectoryPath = $this->appRootPath . DIRECTORY_SEPARATOR . 'Module';

        if (!is_dir($moduleDirectoryPath)) {
            $appPath = $_SERVER['SCRIPT_FILENAME'] ?? null;

            if ($appPath === null) {
                return [];
            }

            $moduleDirectoryPath = dirname($appPath) . DIRECTORY_SEPARATOR . 'Module';

            if (!is_dir($moduleDirectoryPath)) {
                return [];
            }
        }

        $commands = [];
        $camelCaseToKebabCase = function (string $value): string {
            return strtolower(
                (string) preg_replace(
                    pattern: '/(?<!^)[A-Z]/',
                    replacement: '-$0',
                    subject: str_replace(
                        search: '_',
                        replace: '-',
                        subject: $value,
                    ),
                )
            );
        };

        $directoryIterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator(
                directory: $moduleDirectoryPath,
                flags: FilesystemIterator::SKIP_DOTS,
            )
        );

        foreach ($directoryIterator as $fileInfo) {
            if (
                !$fileInfo->isFile()
                || !str_ends_with($fileInfo->getFilename(), 'Controller.php')
            ) {
                continue;
            }

            $pathParts = explode(DIRECTORY_SEPARATOR, $fileInfo->getPathname());
            $consoleDirectoryIndex = array_search(
                needle: 'Console',
                haystack: $pathParts,
                strict: true,
            );

            if (
                $consoleDirectoryIndex === false
                || ($pathParts[$consoleDirectoryIndex - 1] ?? null) !== 'Controller'
                || !isset($pathParts[$consoleDirectoryIndex - 2])
            ) {
                continue;
            }

            $moduleCommandName = $camelCaseToKebabCase($pathParts[$consoleDirectoryIndex - 2]);
            $controllerClassName = $fileInfo->getBasename('.php');
            $controllerCommandName = $camelCaseToKebabCase(
                substr($controllerClassName, 0, -strlen('Controller'))
            );

            if ($controllerCommandName === '') {
                continue;
            }

            $contents = file_get_contents($fileInfo->getPathname());

            if ($contents === false) {
                continue;
            }

            $visibility = null;
            $tokens = token_get_all($contents);
            foreach ($tokens as $tokenIndex => $token) {
                if (!is_array($token)) {
                    continue;
                }

                if (
                    in_array(
                        needle: $token[0],
                        haystack: [T_PUBLIC, T_PROTECTED, T_PRIVATE],
                        strict: true,
                    )
                ) {
                    $visibility = $token[0];
                    continue;
                }

                if ($token[0] !== T_FUNCTION) {
                    continue;
                }

                $isPublicMethod = $visibility !== T_PROTECTED && $visibility !== T_PRIVATE;
                $visibility = null;

                if (!$isPublicMethod) {
                    continue;
                }

                $methodName = null;
                for (
                    $nextTokenIndex = $tokenIndex + 1;
                    isset($tokens[$nextTokenIndex]);
                    $nextTokenIndex++
                ) {
                    $nextToken = $tokens[$nextTokenIndex];

                    if (is_array($nextToken) && $nextToken[0] === T_WHITESPACE) {
                        continue;
                    }

                    if (is_array($nextToken) && $nextToken[0] === T_STRING) {
                        $methodName = $nextToken[1];
                    }

                    break;
                }

                if (
                    $methodName === null
                    || !str_starts_with($methodName, 'action')
                    || $methodName === 'action'
                ) {
                    continue;
                }

                if ($methodName === 'actionIndex') {
                    $commands[] = $controllerCommandName === 'default'
                        ? $moduleCommandName
                        : $moduleCommandName . '/' . $controllerCommandName;
                    continue;
                }

                $commands[] = $moduleCommandName
                    . '/'
                    . $controllerCommandName
                    . '/'
                    . $camelCaseToKebabCase(substr($methodName, strlen('action')));
            }
        }

        $commands = array_values(array_unique($commands));
        sort($commands);

        return $commands;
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
                new ComponentDefinition(
                    class: CoreConsoleOutputHandler::class,
                    interface: OutputHandlerInterface::class
                )
            );
        }

        $this
            ->getComponent(OutputHandlerInterface::class)
            ->outputResponse($response);
    }
}
