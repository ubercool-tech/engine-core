<?php

namespace Engine\Core\App;

use AllowDynamicProperties;
use Engine\Core\App\Contract\ExceptionHandlerInterface;
use Engine\Core\App\Exception\ComponentResolveException;
use Engine\Core\App\Exception\Contract\ExceptionHandlerServiceInterface;
use Engine\Core\App\Exception\CoreException;
use Engine\Core\App\Exception\Handler\CoreExceptionHandler;
use Engine\Core\App\Exception\Handler\CoreHttpExceptionHandler;
use Engine\Core\App\Exception\Service\CoreExceptionHandlerService;
use Engine\Core\Collection\Exception\CollectionIntegrityException;
use Engine\Core\Collection\Exception\CollectionTypeException;
use Engine\Core\Config\AbstractConfig;
use Engine\Core\Config\Configurable;
use Engine\Core\Config\ConfigurableCollection;
use Engine\Core\Config\ConfigurableParam;
use Engine\Core\Config\ConfigurableParamCollection;
use Engine\Core\Module\Contract\ModuleInterface;
use Engine\Core\Route\AppRoute;
use ReflectionClass;
use ReflectionException;
use Throwable;

#[AllowDynamicProperties]
abstract class AbstractApp
{
    private array $container = [];
    private ConfigurableCollection $mergedAppConfig;

    /**
     * @throws CollectionIntegrityException
     */
    public function __construct(
        protected AbstractConfig $config,
        public string $appRootPath,
        public ?AppRoute $route = null,
        public bool $debugMode = false,
    )
    {
        $this->mergedAppConfig = $config->getConfig();

        /**
         * Particular module configuration
         */
        if (
            ($moduleClass = $this->route?->moduleClassName)
            && class_exists($moduleClass)
            && is_subclass_of($moduleClass, ModuleInterface::class)
        ) {
            if (is_callable([$moduleClass, 'getConfig'])) {
                $this->mergedAppConfig = new ConfigurableCollection(
                    ...$this->mergedAppConfig->getElements(),
                    ...$moduleClass::getConfig()->getElements(),
                );
            }
            $this->mergedAppConfig = new ConfigurableCollection(
                new Configurable(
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
     * @param ConfigurableParamCollection|null $config
     *
     * @return T
     *
     * @throws ComponentResolveException
     */
    protected function getComponent(
        string $component,
        ?ConfigurableParamCollection $config = null,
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
                config: new Configurable(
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
     * @template T of object
     *
     * @param class-string<T> $component
     * @param Configurable|null $config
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
        ?Configurable $config = null,
        ?bool $fillContainer = false
    ): object
    {
        $temporaryInstantiatedArguments = [];
        $orderedArgumentsNames = [];
        $variadicArgumentsNames = [];

        if (!class_exists($component) && !interface_exists($component)) {
            throw new CoreException('Class or interface ' . $component . ' not found');
        }

        $this->loadModuleConfigByClass($component);

        /**
         * Прямой переданный конфиг
         */
        if ($config?->config) {
            /**
             * @var ConfigurableParam $nestedConfig
             */
            foreach ($config->config->getElements() as $nestedConfig) {
                if ($nestedConfig->value instanceof Configurable) {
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
                } elseif ($nestedConfig->value instanceof ConfigurableCollection) {
                    /**
                     * @var Configurable $variadicInstance
                     */
                    foreach ($nestedConfig->value->getElements() as $variadicInstance) {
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
                if (isset($temporaryInstantiatedArguments[$constructorParameter->name])) {
                    continue;
                }

                $parameterType = $constructorParameter->getType();
                if ($parameterType->isBuiltin()) {
                    if ($constructorParameter->isDefaultValueAvailable()) {
                        $temporaryInstantiatedArguments[$constructorParameter->name] = $constructorParameter->getDefaultValue();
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
            if (!isset($temporaryInstantiatedArguments[$orderedArgumentName])) {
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
            null !== $this->mergedAppConfig->getElementBy('interface', $class)
            || null !== $this->mergedAppConfig->getElementBy('class', $class)
        );
    }

    /**
     * Register a component's configuration
     *
     * @param Configurable $componentConfig
     *
     * @throws CoreException
     */
    public function configureComponent(Configurable $componentConfig): void
    {
        if (isset($this->container[$componentConfig->class])) {
            throw new CoreException('Reconfiguration of initialized component is prohibited');
        }

        try {
            $this->mergedAppConfig = $this->mergedAppConfig->mergeWith(new ConfigurableCollection($componentConfig));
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
        if (substr($class, 0, 7)  === ('Module' . '\\')) {
            $moduleName = explode('\\', $class)[1];

            $path = $this->appRootPath . 'Module' . DIRECTORY_SEPARATOR  .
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
                     * @var Configurable $instanceDependency
                     */
                    foreach ($fullClassName::getConfig()->getElements() as $instanceDependency) {
                        $existingDependency = $this->mergedAppConfig->getElementBy('interface', $instanceDependency->interface)
                            ?? $this->mergedAppConfig->getElementBy('class', $instanceDependency->class)
                            ?? null;
                        if ($existingDependency === null) {
                            $this->mergedAppConfig = $this->mergedAppConfig->mergeWith(
                                new ConfigurableCollection($instanceDependency)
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
     * @return Configurable|null
     */
    private function getComponentConfig(string $class): ?Configurable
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
        $this->getExceptionHandler()->handle($exception);
    }

    /**
     * @throws CoreException
     */
    protected function getExceptionHandler(): ExceptionHandlerServiceInterface
    {
        if (!$this->isComponentConfigured(ExceptionHandlerServiceInterface::class)) {

            $this->configureComponent(
                new Configurable(
                    class: CoreExceptionHandler::class,
                )
            );
            $this->configureComponent(
                new Configurable(
                    class: CoreHttpExceptionHandler::class,
                )
            );

            $this->configureComponent(
                new Configurable(
                    class: CoreExceptionHandlerService::class,
                    interface: ExceptionHandlerServiceInterface::class,
                    config: new ConfigurableParamCollection(
                        new ConfigurableParam(
                            name: 'handlers',
                            value: $this
                                ->config
                                ->getConfig()
                                ->filterByInterface(ExceptionHandlerInterface::class)
                        )
                    )
                )
            );
        }

        return $this->getComponent(ExceptionHandlerServiceInterface::class);
    }
}
