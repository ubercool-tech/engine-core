<?php

namespace Engine\Component\Engine\Dto;

use Engine\Component\Engine\Abstract\AbstractCollection;
use Engine\Component\Engine\Exception\Collection\CollectionIntegrityException;

/** @extends AbstractCollection<ConfigurableParamDto> */
class ConfigurableParamDtoCollection extends AbstractCollection
{
    /**
     * @param ConfigurableParamDto ...$elements
     *
     * @throws CollectionIntegrityException
     */
    public function __construct(
        ConfigurableParamDto ...$elements,
    ) {
        parent::__construct(...$elements);
    }
}
