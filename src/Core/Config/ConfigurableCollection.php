<?php

namespace Engine\Core\Config;

use Engine\Core\Collection\AbstractCollection;
use Engine\Core\Collection\Exception\CollectionIntegrityException;

/** @extends AbstractCollection<Configurable> */
class ConfigurableCollection extends AbstractCollection
{
    /**
     * @param Configurable ...$elements
     *
     * @throws CollectionIntegrityException
     */
    public function __construct(
        Configurable ...$elements,
    ) {
        parent::__construct(...$elements);
    }
}
