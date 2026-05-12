<?php

namespace Engine\Core\Component;

readonly class ComponentDefinition
{
    /**
     * @param string $class Class name or alias for component
     * @param string|null $interface Interface mapping class name for component
     * @param string|null $alias Component alias name
     * @param ComponentDefinitionParamCollection|null $config Optional component configuration used during instantiation
     */
    public function __construct(
        public string  $class,
        public ?string  $interface = null,
        public ?string $alias = null,
        public ?ComponentDefinitionParamCollection $config = null,
    ) {}
}
