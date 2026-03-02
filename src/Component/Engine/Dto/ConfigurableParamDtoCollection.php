<?php

namespace Engine\Component\Engine\Dto;

use Engine\Component\Engine\Abstract\AbstractCollection;

class ConfigurableParamDtoCollection extends AbstractCollection
{
    public function __construct(
        ConfigurableParamDto ...$elements,
    ) {
        parent::__construct(...$elements);
    }
}
