<?php

namespace Engine\Component\Engine\Dto;

use Engine\Component\Engine\Abstract\AbstractCollection;
use Engine\Component\Engine\Exception\Collection\CollectionIntegrityException;

/** @extends AbstractCollection<ConfigurableDto> */
class ConfigurableDtoCollection extends AbstractCollection
{
    /**
     * @param ConfigurableDto ...$elements
     *
     * @throws CollectionIntegrityException
     */
    public function __construct(
        ConfigurableDto ...$elements,
    ) {
        parent::__construct(...$elements);;
    }
}
