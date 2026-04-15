<?php

namespace Engine\Component\Engine\Object;

use Engine\Component\Engine\Abstract\AbstractCollection;
use Engine\Component\Engine\Exception\Collection\CollectionIntegrityException;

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
