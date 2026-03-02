<?php

namespace Engine\Component\Engine\Dto;

readonly class ConfigurableParamDto
{
    public function __construct(
        public string $name,
        public mixed $value,
    ) {}
}
