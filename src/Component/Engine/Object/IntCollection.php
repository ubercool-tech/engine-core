<?php

namespace Engine\Component\Engine\Object;

use Engine\Component\Engine\Abstract\AbstractCollection;
use Engine\Component\Engine\Exception\Collection\CollectionIntegrityException;

/** @extends AbstractCollection<int> */
class IntCollection extends AbstractCollection
{
    /**
     * @param int ...$elements
     *
     * @throws CollectionIntegrityException
     */
    public function __construct(
        int ...$elements
    ) {
        parent::__construct($elements);
    }
}
