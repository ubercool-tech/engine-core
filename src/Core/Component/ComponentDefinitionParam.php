<?php

namespace Engine\Core\Component;

readonly class ComponentDefinitionParam
{
    public function __construct(
        public string $name,
        public mixed $value,
    ) {}
}
