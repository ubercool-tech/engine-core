<?php

namespace Engine\Component\Engine\Object;

use Engine\Component\Engine\Abstract\AbstractCollection;
use Engine\Component\Engine\Exception\Collection\CollectionIntegrityException;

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
