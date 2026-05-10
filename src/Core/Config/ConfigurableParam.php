<?php

namespace Engine\Core\Config;

readonly class ConfigurableParam
{
    public function __construct(
        public string $name,
        public mixed $value,
    ) {}
}
