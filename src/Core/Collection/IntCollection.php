<?php

namespace Engine\Core\Collection;

use Engine\Core\Collection\Exception\CollectionIntegrityException;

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
        parent::__construct(...$elements);
    }
}
