<?php

namespace Engine\Core\Config;

readonly class Configurable
{
    /**
     * @param string $class Class name or alias for component
     * @param string|null $interface Interface mapping class name for component
     * @param string|null $alias Component alias name
     * @param ConfigurableParamCollection|null $config Optional component configuration used during instantiation
     */
    public function __construct(
        public string $class,
        public ?string $interface = null,
        public ?string $alias = null,
        public ?ConfigurableParamCollection $config = null,
    ) {}
}
