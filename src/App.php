<?php

namespace Engine;

use AllowDynamicProperties;
use Dotenv\Dotenv;
use Engine\Component\Db\Interface\DbInterface;
use Engine\Component\Engine\Abstract\AbstractConfig;
use Engine\Component\Engine\Dto\AppRouteDto;
use Engine\Component\Engine\Dto\ConfigurableDto;
use Engine\Component\Engine\Dto\ConfigurableDtoCollection;
use Engine\Component\Engine\Dto\ConfigurableParamDto;
use Engine\Component\Engine\Dto\ConfigurableParamDtoCollection;
use Engine\Component\Engine\Exception\Collection\CollectionIntegrityException;
use Engine\Component\Engine\Interface\AuthenticationServiceInterface;
use Engine\Component\Engine\Interface\ModuleInterface;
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
    public AuthenticationServiceInterface $auth;
    private array $container = [];

    private ConfigurableDtoCollection $mergedAppConfig;

    /**
     * @throws ReflectionException
     * @throws CollectionIntegrityException
     */
    public function __construct(
        protected AbstractConfig $config,
        public AppRouteDto $route,
        protected string $envPath,
    )
    {
        $dotenv = Dotenv::createImmutable($envPath);
        $dotenv->load();
        foreach ($_ENV as $name => $value) {
            putenv($name . '=' . $value);
        }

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

        if (
            class_exists($class)
            && is_subclass_of($class, ModuleInterface::class)
        ) {
            $app->loadModuleDependencies($class);
        }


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
     * @throws CollectionIntegrityException
     */
    private function instantiate(
        ?string $class = null,
        ?ConfigurableDto $objectConfig = null,
        ?bool $fillContainer = false
    ): Object
    {
        $instantiateArguments = [];
        $instantiateVariadicArguments = [];

        if (
            class_exists($class)
            && is_subclass_of($class, ModuleInterface::class)
        ) {
            $this->loadModuleDependencies($class);
        }

        /**
         * Прямой переданный конфиг
         */
        if ($objectConfig?->config) {
            /**
             * @var ConfigurableParamDto $config
             */
            foreach ($objectConfig->config->getElements() as $config) {
                if ($config->value instanceof ConfigurableDto) {
                    $instantiateArguments[$config->name] = $this->instantiate(
                        class: $config->value->class,
                        objectConfig: $config->value->config ?? null,
                    );
                } else {
                    // Variadic arguments
                    if (is_array($config->value)) {
                        $instantiateArguments = $config->value;
                    } elseif ($config->value instanceof ConfigurableDtoCollection) {
                        /**
                         * @var ConfigurableDto $variadicInstance
                         */
                        foreach ($config->value->getElements() as $variadicInstance) {
                            $instantiateVariadicArguments[] = $this->instantiate(
                                class: $variadicInstance->class,
                                objectConfig: $variadicInstance->config ?? null,
                            );
                        }
                    } else {
                        $instantiateArguments[$config->name] = $config->value;
                    }
                }
            }
        }

        $orderedInstantiateArguments = [];
        /**
         * Внедрение зависимостей из контейнера
         */
        $constructor = new ReflectionClass($class)->getConstructor();
        if ($constructor) {
            foreach ($constructor->getParameters() as $constructorParameter) {
                if ($constructorParameter->isVariadic()) {
                    break;
                }
                $argumentClass = $constructorParameter->getType()->getName();
                if (
                    !isset($instantiateArguments[$constructorParameter->name])
                    && isset($this->container[$argumentClass])
                ) {
                    /**
                     * Кейс в конфиге нет прямого указания реализации, но в контейнере уже есть нужный класс
                     */
                    $orderedInstantiateArguments[] = $this->container[$argumentClass];
                } elseif ($fillContainer) {
                    /**
                     * Приоритет DI:
                     * 1 - Конфиг переданный в настройках класса
                     * 2 - Конфиг по интерфейсу класса
                     * 3 - Конфиг по имени класса
                     */
                    if (isset($instantiateArguments[$constructorParameter->name])) {
                        $orderedInstantiateArguments[] = $instantiateArguments[$constructorParameter->name];
                        continue;
                    }

                    $appParamConfig = $this->mergedAppConfig->getElementBy('interface', $argumentClass)
                        ?? $this->mergedAppConfig->getElementBy('class', $argumentClass)
                        ?? null;

                    if ($appParamConfig) {
                        $orderedInstantiateArguments[] = $this
                            ->instantiate(
                                class: $appParamConfig->class,
                                objectConfig: $appParamConfig,
                                fillContainer: true,
                            );
                    } elseif (class_exists($argumentClass)) {
                        $orderedInstantiateArguments[] = $this
                            ->instantiate(
                                class: $argumentClass,
                                fillContainer: true,
                            );
                    }
                }
            }
        }
        $orderedInstantiateArguments = [
            ...$orderedInstantiateArguments,
            ...$instantiateVariadicArguments
        ];
        $instance = new $class(...$orderedInstantiateArguments);

        if ($fillContainer) {
            $this->container[$class] = $instance;
            if ($objectConfig?->alias) {
                $this->{$objectConfig->alias} = $this->container[$class];
            }
        }

        return $instance;
    }

    /**
     * @param ConfigurableDto $configurableDto
     *
     * @return void
     *
     * @throws ReflectionException
     * @throws CollectionIntegrityException
     */
    public function setComponent(ConfigurableDto $configurableDto): void
    {
        $this->instantiate(
            class: $configurableDto->class,
            objectConfig: $configurableDto,
            fillContainer: true,
        );
    }

    /**
     * @throws ReflectionException
     * @throws CollectionIntegrityException
     */
    public function loadModuleDependencies(string $class): void
    {
        /**
         * Класс хранит конфиг в статическом методе
         *
         * @var ConfigurableDto $instanceDependency
         */
        foreach ($class::getConfig()->getElements() as $instanceDependency) {
            $existingDependency = $this->mergedAppConfig->getElementBy('interface', $instanceDependency->interface)
                ?? $this->mergedAppConfig->getElementBy('class', $instanceDependency->class)
                ?? null;
            if ($existingDependency === null) {

                $this->container[$instanceDependency->interface ?? $instanceDependency->class] =
                    $this->instantiate(
                        class: $instanceDependency->class,
                        objectConfig: $instanceDependency->config,
                        fillContainer: true,
                    );

                $this->mergedAppConfig->mergeWith(
                    new ConfigurableDtoCollection($instanceDependency)
                );
            }
        }
    }

    public function getConfig(): ConfigurableDtoCollection
    {
        return $this->mergedAppConfig;
    }
}
