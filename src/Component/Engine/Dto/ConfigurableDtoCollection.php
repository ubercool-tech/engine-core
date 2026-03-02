<?php

namespace Engine\Component\Engine\Dto;

use Engine\Component\Engine\Abstract\AbstractCollection;

class ConfigurableDtoCollection extends AbstractCollection
{
    public function __construct(
        ConfigurableDto ...$elements,
    ) {
        parent::__construct(...$elements);;
    }
}
