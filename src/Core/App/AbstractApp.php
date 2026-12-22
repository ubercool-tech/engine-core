<?php

namespace Engine\Core\App;

use AllowDynamicProperties;
use Engine\Core\App\Contract\ClassResolverInterface;
use Engine\Core\App\Contract\ExceptionHandlerInterface;
use Engine\Core\App\Exception\ComponentResolveException;
use Engine\Core\App\Exception\Contract\ExceptionHandlerServiceInterface;
use Engine\Core\App\Exception\CoreException;
use Engine\Core\App\Exception\Handler\CoreConsoleCommandNotFoundExceptionHandler;
use Engine\Core\App\Exception\Handler\CoreExceptionHandler;
use Engine\Core\App\Exception\Handler\CoreHttpExceptionHandler;
use Engine\Core\App\Exception\InvalidConfigurationException;
use Engine\Core\App\Exception\Service\CoreExceptionHandlerService;
use Engine\Core\Collection\Exception\CollectionIntegrityException;
use Engine\Core\Collection\Exception\CollectionTypeException;
use Engine\Core\Component\AbstractDefinition;
use Engine\Core\Component\ComponentDefinition;
use Engine\Core\Component\ComponentDefinitionCollection;
use Engine\Core\Component\ComponentDefinitionParam;
use Engine\Core\Component\ComponentDefinitionParamCollection;
use Engine\Core\Module\Contract\ModuleInterface;
use Engine\Core\Route\AppRoute;
use Engine\Core\ValueObject\ClassName;
use Engine\FileProcessor\Contract\Processor\FileProcessorInterface;
use Engine\FileProcessor\Service\FileProcessorService;
use Engine\FileProcessor\Service\Processor\CommonFileProcessor;
use Engine\FileProcessor\Service\Processor\LogFileProcessor;
use Engine\Logger\Contract\LoggerInterface;
use Engine\Logger\Enum\LogLevelEnum;
use Engine\Logger\FileLogger;
use ReflectionClass;
use ReflectionException;
use ReflectionNamedType;
use Throwable;

#[AllowDynamicProperties]
abstract class AbstractApp
{
    private array $container = [];

    private array $resolvingComponents = [];

    private AppDefinitionContext $definitionContext;

    /**
     * @throws CollectionIntegrityException|CollectionTypeException
     * @throws CoreException
     * @throws InvalidConfigurationException
     */
    public function __construct(
        protected AbstractDefinition $config,
        public string $appRootPath,
        public ?AppRoute $route = null,
        public bool $debugMode = false,
        private $mergedAppConfig = new ComponentDefinitionCollection(),
    )
    {
        if ($appRootPath === '' || str_ends_with($appRootPath, DIRECTORY_SEPARATOR)) {
            throw new InvalidConfigurationException(
                'appRootPath must not be empty and must not end with directory separator'
            );
        }

        $this->definitionContext = new AppDefinitionContext(
            route: $route,
            debugMode: $debugMode,
            appRootPath: $appRootPath,
            config: $config,
        );

        $this->mergedAppConfig = $config::getDefinitions($this->definitionContext)
            ?? new ComponentDefinitionCollection();
        $this->registerDefaultComponents();

        /**
         * Particular module configuration
         */
        if (
            ($moduleClass = $this->route?->moduleClassName)
            && class_exists($moduleClass)
            && is_subclass_of($moduleClass, ModuleInterface::class)
        ) {
            if (is_callable([$moduleClass, 'getDefinitions'])) {
                $this->mergedAppConfig = $this
                    ->mergedAppConfig
                    ->mergeWith($moduleClass::getDefinitions($this->definitionContext));
            }

            $this->mergedAppConfig = new ComponentDefinitionCollection(
                new ComponentDefinition(
                    class: $moduleClass,
                ),
                ...$this->mergedAppConfig->getElements(),
            );
        }
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $component
     * @param ComponentDefinitionParamCollection|null $config
     *
     * @return T
     *
     * @throws ComponentResolveException
     */
    protected function getComponent(
        string $component,
        ?ComponentDefinitionParamCollection $config = null,
    ): object
    {
        try {
            if (isset($this->container[$component])) {
                return $this->container[$component];
            }

            $this->loadModuleConfigByClass($component);

            if (!$config && $this->isComponentConfigured($component)) {
                $componentConfiguration = $this->getComponentConfig($component);
                $config = $componentConfiguration->config;
            }

            return $this->instantiate(
                component: $component,
                config: new ComponentDefinition(
                    class: $componentConfiguration->class ?? $component,
                    config: $config,
                ),
                fillContainer: true,
            );
        } catch (
            ReflectionException
            | CollectionIntegrityException
            | CollectionTypeException
            | CoreException
            $e
        ) {
            throw new ComponentResolveException('Unable to resolve component: ' . $component, 0 , $e);
        }
    }

    /**
     * @throws ComponentResolveException
     */
    public function resolveClass(
        ClassName $className,
    ): object
    {
        return $this->getComponent($className->value);
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $component
     * @param ComponentDefinition|null $config
     * @param bool|null $fillContainer
     *
     * @return T
     *
     * @throws CollectionIntegrityException
     * @throws CollectionTypeException
     * @throws CoreException
     * @throws ReflectionException
     */
    private function instantiate(
        string $component,
        ?ComponentDefinition $config = null,
        ?bool $fillContainer = false
    ): object
    {
        $temporaryInstantiatedArguments = [];
        $orderedArgumentsNames = [];
        $variadicArgumentsNames = [];

        if (!class_exists($component) && !interface_exists($component)) {
            throw new CoreException('Class or interface ' . $component . ' not found');
        }

        $resolvingComponent = $component === ($config?->class ?? $component)
            ? $component
            : $component . ' => ' . $config->class;

        if (isset($this->resolvingComponents[$resolvingComponent])) {
            throw new CoreException(
                'Circular DI dependency detected: '
                . implode(' -> ', [...array_values($this->resolvingComponents), $resolvingComponent])
            );
        }

        $this->resolvingComponents[$resolvingComponent] = $resolvingComponent;

        try {
            $this->loadModuleConfigByClass($component);

            /**
             * Apply the configuration passed directly to this component.
             */
            if ($config?->config) {
                /**
                 * @var ComponentDefinitionParam $nestedConfig
                 */
                foreach ($config->config as $nestedConfig) {
                    if ($nestedConfig->value instanceof ComponentDefinition) {
                        // Exclude re-instancing particular instance of parameter with interface-type
                        $temporaryInstantiatedArguments[$nestedConfig->name] = (
                            !$nestedConfig->value->config
                            && ($configured = $this->getComponentConfig($nestedConfig->value->class))
                        )
                            ?  $this->instantiate(
                                component: $configured->interface ?? $configured->class,
                                config: $configured
                            )
                            : $this->instantiate(
                                component: $nestedConfig->value->class,
                                config: $nestedConfig->value,
                            );
                    } elseif (is_array($nestedConfig->value)) {
                        // Variadic arguments
                        $temporaryInstantiatedArguments[$nestedConfig->name] = $nestedConfig->value;
                    } elseif ($nestedConfig->value instanceof ComponentDefinitionCollection) {
                        /**
                         * @var ComponentDefinition $variadicInstance
                         */
                        foreach ($nestedConfig->value as $variadicInstance) {
                            $temporaryInstantiatedArguments[$nestedConfig->name][] = $this->instantiate(
                                component: $variadicInstance->interface ?? $variadicInstance->class,
                                config: $variadicInstance ?? null,
                            );
                        }
                    } else {
                        $temporaryInstantiatedArguments[$nestedConfig->name] = $nestedConfig->value;
                    }
                }
            }

            /**
             * Prioritized DI
             */
            $constructor = new ReflectionClass($config->class ?? $component)->getConstructor();
            if ($constructor) {
                foreach ($constructor->getParameters() as $constructorParameter) {
                    /**
                     * Variadic arguments that passed as complete instantiated objects
                     * are always passed in the end of method's argument list
                     */
                    if ($constructorParameter->isVariadic()) {
                        $variadicArgumentsNames[] = $constructorParameter->name;
                        continue;
                    } else {
                        $orderedArgumentsNames[] = $constructorParameter->name;
                    }

                    /**
                     * Class instantiation priority with DI:
                     * 1 - Config or value passed in class settings
                     * 2 - Previously loaded class instance from the container
                     * 3 - Instance by class interface config from container configuration
                     * 4 - Instance by target class config from container configuration
                     * 5 - Attempt to instantiate the class (with instances and config from container)
                     * 6 - Default value from the class (if argument type is a class)
                     */

                    // 1
                    if (array_key_exists($constructorParameter->name, $temporaryInstantiatedArguments)) {
                        continue;
                    }

                    $parameterType = $constructorParameter->getType();
                    if (!$parameterType instanceof ReflectionNamedType || $parameterType->isBuiltin()) {
                        if ($constructorParameter->isDefaultValueAvailable()) {
                            $temporaryInstantiatedArguments[$constructorParameter->name] = $constructorParameter
                                ->getDefaultValue();
                        }
                        continue;
                    }

                    // 2
                    $argumentClass = $parameterType->getName();
                    if (isset($this->container[$argumentClass])) {
                        $temporaryInstantiatedArguments[$constructorParameter->name] = $this->container[$argumentClass];
                        continue;
                    }

                    // 3, 4
                    if ($appParamConfig = $this->getComponentConfig($argumentClass)) {
                        $temporaryInstantiatedArguments[$constructorParameter->name] = $this
                            ->instantiate(
                                component: $appParamConfig->interface ?? $appParamConfig->class,
                                config: $appParamConfig,
                                fillContainer: true,
                            );
                        continue;
                    }

                    // 5
                    if (class_exists($argumentClass) || interface_exists($argumentClass)) {
                        $temporaryInstantiatedArguments[$constructorParameter->name] = $this
                            ->instantiate(
                                component: $argumentClass,
                            );
                        continue;
                    }

                    if ($constructorParameter->isDefaultValueAvailable()) {
                        $temporaryInstantiatedArguments[$constructorParameter->name] = $constructorParameter->getDefaultValue();
                    }
                }
            }
            $finalArgumentArray = [];

            foreach ($orderedArgumentsNames as $orderedArgumentName) {
                if (!array_key_exists($orderedArgumentName, $temporaryInstantiatedArguments)) {
                    throw new CoreException(
                        'Engine DI error occurred. Failed to resolve ' . $component . '::' . $orderedArgumentName
                    );
                }
                $finalArgumentArray[] = $temporaryInstantiatedArguments[$orderedArgumentName];
            }
            foreach ($variadicArgumentsNames as $variadicArgumentName) {
                if (isset($temporaryInstantiatedArguments[$variadicArgumentName])) {
                    foreach ($temporaryInstantiatedArguments[$variadicArgumentName] as $variadicArgument) {
                        $finalArgumentArray[] = $variadicArgument;
                    }
                }
            }

            $classToInstantiate = $config ? $config->class : $component;
            $instance = new $classToInstantiate(...$finalArgumentArray);

            if ($fillContainer) {
                $this->container[$component] = $instance;
                if ($config?->alias) {
                    $this->{$config->alias} = $this->container[$component];
                }
            }

            return $instance;
        } finally {
            unset($this->resolvingComponents[$resolvingComponent]);
        }
    }

    /**
     * Register an instanced component in container
     * Method will overwrite an existing relevant class key in container
     *
     * @param mixed $object
     * @param string|null $interfaceName
     *
     * @return void
     * @throws CoreException
     */
    public function setComponent(object $object, ?string $interfaceName = null): void
    {
        if ($interfaceName && !($object instanceof $interfaceName)) {
            throw new CoreException(
                'Class ' . $object . ' should implement ' . $interfaceName
            );
        }

        $this->container[$interfaceName ?? $object::class] = $object;
    }

    /**
     * @param string $class
     *
     * @return bool
     */
    public function isComponentConfigured(string $class): bool
    {
        return (
            $this->mergedAppConfig
            && (
                null !== $this->mergedAppConfig->getElementBy('interface', $class)
                || null !== $this->mergedAppConfig->getElementBy('class', $class)
            )
        );
    }

    /**
     * Register a component's configuration
     *
     * @param ComponentDefinition $componentConfig
     *
     * @throws CoreException
     */
    public function configureComponent(ComponentDefinition $componentConfig): void
    {
        if (isset($this->container[$componentConfig->class])) {
            throw new CoreException('Reconfiguration of initialized component is prohibited');
        }

        try {
            if ($this->mergedAppConfig === null) {
                $this->mergedAppConfig = new ComponentDefinitionCollection();
            }
            $this->mergedAppConfig = $this->mergedAppConfig->mergeWith(new ComponentDefinitionCollection($componentConfig));
        } catch (Throwable $throwable) {
            throw new CoreException(
                message: 'Unable to configure component: ' . $componentConfig->class,
                previous: $throwable,
                context: [
                    'componentConfig' => $componentConfig
                ]
            );
        }
    }

    /**
     * Preloading module instance configuration of requested component
     *
     * @param string $class
     *
     * @return void
     *
     * @throws CollectionIntegrityException
     * @throws ReflectionException
     * @throws CollectionTypeException
     */
    private function loadModuleConfigByClass(string $class): void
    {
        if (substr($class, 0, 7) === ('Module' . '\\')) {
            $moduleName = explode('\\', $class)[1];

            $path = $this->appRootPath . DIRECTORY_SEPARATOR . 'Module' . DIRECTORY_SEPARATOR .
                $moduleName . DIRECTORY_SEPARATOR .
                $moduleName . 'Module.php';
            if (is_file($path)) {
                require_once($path);

                $fullClassName = 'Module' . '\\' . $moduleName . '\\' . $moduleName . 'Module';

                if (
                    class_exists($fullClassName)
                    && is_subclass_of($fullClassName, ModuleInterface::class)
                    && !isset($this->container[$fullClassName])
                ) {
                    /**
                     * Module config is stored in result of static method on purpose
                     *
                     * @var ComponentDefinition $instanceDependency
                     */
                    foreach (
                        $fullClassName::getDefinitions($this->definitionContext)
                        as $instanceDependency
                    ) {
                        $existingDependency = $this->mergedAppConfig->getElementBy('interface', $instanceDependency->interface)
                            ?? $this->mergedAppConfig->getElementBy('class', $instanceDependency->class)
                            ?? null;
                        if ($existingDependency === null) {
                            $this->mergedAppConfig = $this->mergedAppConfig->mergeWith(
                                new ComponentDefinitionCollection($instanceDependency)
                            );
                        }
                    }
                }
            }
        }
    }

    /**
     * @param string $class
     *
     * @return ComponentDefinition|null
     */
    private function getComponentConfig(string $class): ?ComponentDefinition
    {
       return $this->mergedAppConfig->getElementBy('interface', $class)
           ?? $this->mergedAppConfig->getElementBy('class', $class)
           ?? null;
    }

    /**
     * @param Object $controllerObject
     *
     * @param AppRoute $route
     *
     * @return array
     */
    abstract protected function getParams(Object $controllerObject, AppRoute $route): array;

    /**
     * @return AppRoute
     */
    abstract protected function getRoute(): AppRoute;

    /**
     * @param mixed $response
     *
     * @return void
     */
    abstract protected function outputResponse(mixed $response): void;

    /**
     * @param Throwable $exception
     *
     * @return void
     *
     * @throws ComponentResolveException|CoreException
     */
    protected function handleException(Throwable $exception): void
    {
        $this->registerDefaultComponents();
        $this->getComponent(ExceptionHandlerServiceInterface::class)->handle($exception);
    }

    /**
     * @throws CollectionIntegrityException
     * @throws CoreException
     */
    protected function registerDefaultComponents(): void
    {
        /**
         * Dynamic component resolver
         */
        if (!$this->isComponentConfigured(ClassResolverInterface::class)) {
            $this->configureComponent(
                new ComponentDefinition(
                    class: AppClassResolver::class,
                    interface: ClassResolverInterface::class,
                    config: new ComponentDefinitionParamCollection(
                        new ComponentDefinitionParam(
                            name: 'app',
                            value: $this,
                        ),
                    ),
                ),
            );
        }

        /**
         * File Processor
         */
        if (!$this->isComponentConfigured(FileProcessorInterface::class)) {
            $this->configureComponent(
                new ComponentDefinition(
                    class: FileProcessorService::class,
                    interface: FileProcessorInterface::class,
                    config: new ComponentDefinitionParamCollection(
                        new ComponentDefinitionParam(
                            name: 'fileProcessor',
                            value: new ComponentDefinitionCollection(
                                new ComponentDefinition(
                                    class: CommonFileProcessor::class,
                                ),
                                new ComponentDefinition(
                                    class: LogFileProcessor::class,
                                ),
                            )
                        )
                    )
                )
            );
        }

        /**
         * File Logger
         */
        if (!$this->isComponentConfigured(LoggerInterface::class)) {
            $this->configureComponent(
                new ComponentDefinition(
                    class: FileLogger::class,
                    interface: LoggerInterface::class,
                    alias: 'logger',
                    config:  new ComponentDefinitionParamCollection(
                        new ComponentDefinitionParam(
                            name: 'logLevel',
                            value: $this->debugMode ? LogLevelEnum::INFO : LogLevelEnum::ERROR,
                        ),
                        new ComponentDefinitionParam(
                            name: 'logPath',
                            value: $this->appRootPath . DIRECTORY_SEPARATOR . 'DebugLog'
                        )
                    ),
                )
            );
        }

        /**
         * Exception Handler
         */
        if (!$this->isComponentConfigured(ExceptionHandlerServiceInterface::class)) {

            $this->configureComponent(
                new ComponentDefinition(
                    class: CoreExceptionHandler::class,
                )
            );
            $this->configureComponent(
                new ComponentDefinition(
                    class: CoreConsoleCommandNotFoundExceptionHandler::class,
                )
            );
            $this->configureComponent(
                new ComponentDefinition(
                    class: CoreHttpExceptionHandler::class,
                )
            );

            $this->configureComponent(
                new ComponentDefinition(
                    class: CoreExceptionHandlerService::class,
                    interface: ExceptionHandlerServiceInterface::class,
                    config: new ComponentDefinitionParamCollection(
                        new ComponentDefinitionParam(
                            name: 'handlers',
                            value: $this
                                ->mergedAppConfig
                                ->filterByInterface(ExceptionHandlerInterface::class)
                        )
                    )
                )
            );
        }
    }
}
