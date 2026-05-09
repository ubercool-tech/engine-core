<?php

namespace Engine;

use AllowDynamicProperties;
use Engine\Component\Db\Interface\DbInterface;
use Engine\Component\Engine\Abstract\AbstractConfig;
use Engine\Component\Engine\Dto\AppRouteDto;
use Engine\Component\Engine\Dto\ConfigurableDto;
use Engine\Component\Engine\Dto\ConfigurableDtoCollection;
use Engine\Component\Engine\Dto\ConfigurableParamDto;
use Engine\Component\Engine\Dto\ConfigurableParamDtoCollection;
use Engine\Component\Engine\Exception\Collection\CollectionIntegrityException;
use Engine\Component\Engine\Exception\Collection\CollectionTypeException;
use Engine\Component\Engine\Exception\Common\EngineException;
use Engine\Component\Engine\Object\EngineConfig\Interface\ModuleInterface;
use Engine\Component\Engine\Service\Interface\EngineAuthenticationServiceInterface;
use Engine\Component\Logger\Interface\LoggerInterface;
use Engine\Component\Trait\DebugTrait;
use ReflectionClass;
use ReflectionException;

#[AllowDynamicProperties]
abstract class App
{
    use DebugTrait;

    public static self $instance;
    public DbInterface $db;
    public LoggerInterface $logger;
    public EngineAuthenticationServiceInterface $auth;
    private array $container = [];
    private ?string $currentLoadingModuleName = null;

    private ConfigurableDtoCollection $mergedAppConfig;

    /**
     * @throws ReflectionException
     * @throws CollectionIntegrityException
     * @throws EngineException|CollectionTypeException
     */
    public function __construct(
        protected AbstractConfig $config,
        public string $appRootPath,
        public ?AppRouteDto $route = null,
    )
    {
        $this->mergedAppConfig = $config->getConfig();

        /**
         * Конфиг подвязанный к конкретному модулю (может быть пустой)
         */
        if (
            ($moduleClass = $this->route?->moduleClassName)
            && class_exists($moduleClass)
            && is_subclass_of($moduleClass, ModuleInterface::class)
        ) {
            if (is_callable([$moduleClass, 'getConfig'])) {
                $this->mergedAppConfig = new ConfigurableDtoCollection(
                    ...$this->mergedAppConfig->getElements(),
                    ...$moduleClass::getConfig()->getElements(),
                );
            }
            $this->mergedAppConfig = new ConfigurableDtoCollection(
                new ConfigurableDto(
                    class: $moduleClass,
                ),
                ...$this->mergedAppConfig->getElements(),
            );
        }

        foreach ($this->mergedAppConfig as $componentConfig) {
            $this->instantiate(
                class: $componentConfig->class,
                objectConfig: $componentConfig,
                fillContainer: true,
            );
        }

        self::$instance = $this;
    }

    /**
     * @param string $class
     * @param ConfigurableParamDtoCollection|null $objectConfig
     *
     * @return Object
     *
     * @throws ReflectionException
     * @throws CollectionIntegrityException
     * @throws EngineException
     * @throws CollectionTypeException
     */
    public static function createObject(
        string $class,
        ?ConfigurableParamDtoCollection $objectConfig = null,
    ): Object
    {
        $app = self::$instance;
        if (isset($app->container[$class])) {
            return $app->container[$class];
        }

        if (!class_exists($class)) {
            throw new EngineException('Class ' . $class . ' not found');
        }

        $app->loadModuleConfigByClass($class);

        return $app->instantiate(
            class: $class,
            objectConfig: new ConfigurableDto(
                class: $class,
                config: $objectConfig,
            ),
            fillContainer: true,
        );
    }

    /**
     * @param string|null $class
     * @param ConfigurableDto|null $objectConfig
     * @param bool|null $fillContainer
     *
     * @return Object
     *
     * @throws ReflectionException
     * @throws CollectionIntegrityException|EngineException|CollectionTypeException
     */
    private function instantiate(
        ?string $class = null,
        ?ConfigurableDto $objectConfig = null,
        ?bool $fillContainer = false
    ): Object
    {
        $temporaryInstantiatedArguments = [];
        $orderedArgumentsNames = [];
        $variadicArgumentsNames = [];

        if (!class_exists($class) && !interface_exists($class)) {
            throw new EngineException('Class or interface ' . $class . ' not found');
        }

        $this->loadModuleConfigByClass($class);

        /**
         * Прямой переданный конфиг
         */
        if ($objectConfig?->config) {
            /**
             * @var ConfigurableParamDto $config
             */
            foreach ($objectConfig->config->getElements() as $config) {
                if ($config->value instanceof ConfigurableDto) {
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
                } elseif ($config->value instanceof ConfigurableDtoCollection) {
                    /**
                     * @var ConfigurableDto $variadicInstance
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
                throw new EngineException(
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
     * Setting a component in container will overwrite an existing mapped class in container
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
     * Preloading module instance of requested class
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
                     * @var ConfigurableDto $instanceDependency
                     */
                    foreach ($fullClassName::getConfig()->getElements() as $instanceDependency) {
                        $existingDependency = $this->mergedAppConfig->getElementBy('interface', $instanceDependency->interface)
                            ?? $this->mergedAppConfig->getElementBy('class', $instanceDependency->class)
                            ?? null;
                        if ($existingDependency === null) {
                            $this->mergedAppConfig = $this->mergedAppConfig->mergeWith(
                                new ConfigurableDtoCollection($instanceDependency)
                            );
                        }
                    }
                }
            }
        }
    }
}