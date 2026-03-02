<?php

namespace Engine\Component\Engine\Dto;

readonly class ConfigurableDto
{
    /**
     * @param string $class Наименование класса для хранилища классов DI
     * @param string|null $interface Если передан интерфейс, то этот класс будет маппится во все параметры с этим интерфейсом
     * @param string|null $alias Алиас для контейнера приложения
     * @param ConfigurableParamDtoCollection|null $config
     */
    public function __construct(
        public string $class,
        public ?string $interface = null,
        public ?string $alias = null,
        public ?ConfigurableParamDtoCollection $config = null,
    ) {}
}
