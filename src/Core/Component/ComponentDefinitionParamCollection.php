<?php

namespace Engine\Core\Component;

use Engine\Core\Collection\AbstractCollection;
use Engine\Core\Collection\Exception\CollectionIntegrityException;

/** @extends AbstractCollection<ComponentDefinitionParam> */
class ComponentDefinitionParamCollection extends AbstractCollection
{
    /**
     * @param ComponentDefinitionParam ...$elements
     *
     * @throws CollectionIntegrityException
     */
    public function __construct(
        ComponentDefinitionParam ...$elements,
    ) {
        parent::__construct(...$elements);
    }
}
