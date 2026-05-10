<?php

namespace Engine\Core\App;

use AllowDynamicProperties;
use Engine\Core\App\Exception\ComponentResolveException;
use Engine\Core\App\Exception\CoreException;
use Engine\Core\Collection\Exception\CollectionIntegrityException;
use Engine\Core\Collection\Exception\CollectionTypeException;
use Engine\Core\Config\AbstractConfig;
use Engine\Core\Config\Configurable;
use Engine\Core\Config\ConfigurableCollection;
use Engine\Core\Config\ConfigurableParam;
use Engine\Core\Config\ConfigurableParamCollection;
use Engine\Core\Module\Contract\ModuleInterface;
use Engine\Core\Route\AppRoute;
use Engine\Database\Contract\DbInterface;
use Engine\Logger\Contract\LoggerInterface;
use ReflectionClass;
use ReflectionException;
use Throwable;

#[AllowDynamicProperties]
abstract class AbstractApp
{
    public DbInterface $db;
    public LoggerInterface $logger;
    private array $container = [];
    private ConfigurableCollection $mergedAppConfig;


    /**
     * @throws CollectionIntegrityException
     */
    public function __construct(
        protected AbstractConfig $config,
        public string $appRootPath,
        public ?AppRoute $route = null,
        public readonly bool $debugMode = false,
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
     * @param class-string<T> $class
     * @param ConfigurableParamCollection|null $objectConfig
     *
     * @return T
     *
     * @throws ComponentResolveException
     */
    protected function getComponent(
        string $class,
        ?ConfigurableParamCollection $objectConfig = null,
    ): object
    {
        try {
            if (isset($this->container[$class])) {
                return $this->container[$class];
            }

            if (!class_exists($class)) {
                throw new CoreException('Class ' . $class . ' not found');
            }

            $this->loadModuleConfigByClass($class);

            return $this->instantiate(
                class: $class,
                objectConfig: new Configurable(
                    class: $class,
                    config: $objectConfig,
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
            throw new ComponentResolveException('Unable to resolve component: ' . $class, 0 , $e);
        }
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     * @param Configurable|null $objectConfig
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
        string $class,
        ?Configurable $objectConfig = null,
        ?bool $fillContainer = false
    ): object
    {
        $temporaryInstantiatedArguments = [];
        $orderedArgumentsNames = [];
        $variadicArgumentsNames = [];

        if (!class_exists($class) && !interface_exists($class)) {
            throw new CoreException('Class or interface ' . $class . ' not found');
        }

        $this->loadModuleConfigByClass($class);

        /**
         * Прямой переданный конфиг
         */
        if ($objectConfig?->config) {
            /**
             * @var ConfigurableParam $config
             */
            foreach ($objectConfig->config->getElements() as $config) {
                if ($config->value instanceof Configurable) {
                    // Exclude re-instancing particular instance of parameter with interface-type
                    $temporaryInstantiatedArguments[$config->name] = (
                        !$config->value->config
                        && ($configured = $this->config->getConfig()->getElementBy('class', $config->value->class))
                    )
                        ?  $this->instantiate(
                            class: $configured->class,
                            objectConfig: $configured
                        )
                        : $this->instantiate(
                            class: $config->value->class,
                            objectConfig: $config->value,
                        );
                } elseif (is_array($config->value)) {
                    // Variadic arguments
                    $temporaryInstantiatedArguments[$config->name] = $config->value;
                } elseif ($config->value instanceof ConfigurableCollection) {
                    /**
                     * @var Configurable $variadicInstance
                     */
                    foreach ($config->value->getElements() as $variadicInstance) {
                        $temporaryInstantiatedArguments[$config->name][] = $this->instantiate(
                            class: $variadicInstance->class,
                            objectConfig: $variadicInstance ?? null,
                        );
                    }
                } else {
                    $temporaryInstantiatedArguments[$config->name] = $config->value;
                }
            }
        }

        /**
         * Prioritized DI
         */
        $constructor = new ReflectionClass($class)->getConstructor();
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
                $appParamConfig = $this->mergedAppConfig->getElementBy('interface', $argumentClass) // 3
                    ?? $this->mergedAppConfig->getElementBy('class', $argumentClass) // 4
                    ?? null;

                if ($appParamConfig) {
                    $temporaryInstantiatedArguments[$constructorParameter->name] = $this
                        ->instantiate(
                            class: $appParamConfig->class,
                            objectConfig: $appParamConfig,
                            fillContainer: true,
                        );
                    continue;
                }
                // 5
                if (class_exists($class) || interface_exists($class)) {
                    $temporaryInstantiatedArguments[$constructorParameter->name] = $this
                        ->instantiate(
                            class: $argumentClass,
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
                    'Engine DI error occurred. Failed to resolve ' . $class . '::' . $orderedArgumentName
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

        $instance = new $class(...$finalArgumentArray);

        if ($fillContainer) {
            $this->container[$class] = $instance;
            if ($objectConfig?->alias) {
                $this->{$objectConfig->alias} = $this->container[$class];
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
     */
    public function setComponent(Object $object, ?string $interfaceName = null): void
    {
        $this->container[$interfaceName ?? $object::class] = $object;
    }

    /**
     * @param string $class
     *
     * @return bool
     */
    public function isComponentConfigured(string $class): bool
    {
        return null !== ($this->mergedAppConfig->getElementBy('interface', $class)
            ?? $this->mergedAppConfig->getElementBy('class', $class)
            ?? null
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
                'Unable to confiture component: ' . $componentConfig->class,
                0,
                $throwable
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
     */
    abstract protected function handleException(Throwable $exception): void;
}
