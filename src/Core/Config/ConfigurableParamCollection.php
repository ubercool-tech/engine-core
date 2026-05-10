<?php

namespace Engine\Core\Config;

use Engine\Core\Collection\AbstractCollection;
use Engine\Core\Collection\Exception\CollectionIntegrityException;

/** @extends AbstractCollection<ConfigurableParam> */
class ConfigurableParamCollection extends AbstractCollection
{
    /**
     * @param ConfigurableParam ...$elements
     *
     * @throws CollectionIntegrityException
     */
    public function __construct(
        ConfigurableParam ...$elements,
    ) {
        parent::__construct(...$elements);
    }
}
