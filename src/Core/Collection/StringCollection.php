<?php

namespace Engine\Core\Collection;

use Engine\Core\Collection\Exception\CollectionIntegrityException;

/** @extends AbstractCollection<string> */
class StringCollection extends AbstractCollection
{
    /**
     * @param string ...$elements
     *
     * @throws CollectionIntegrityException
     */
    public function __construct(
        string ...$elements
    ) {
        parent::__construct(...$elements);
    }
}
