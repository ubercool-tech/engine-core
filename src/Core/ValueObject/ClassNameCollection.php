<?php

namespace Engine\Core\ValueObject;

use Engine\Core\Collection\AbstractCollection;
use Engine\Core\Collection\Exception\CollectionIntegrityException;

/** @extends AbstractCollection<ClassName> */
class ClassNameCollection extends AbstractCollection
{
    /**
     * @param ClassName ...$elements
     *
     * @throws CollectionIntegrityException
     */
    public function __construct(
        ClassName ...$elements
    )
    {
        parent::__construct(...$elements);
    }
}
