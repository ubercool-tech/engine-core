<?php

namespace Engine\Core\Auth;

use Engine\Core\Auth\Contract\CoreUserInterface;
use Engine\Core\Collection\AbstractCollection;
use Engine\Core\Collection\Exception\CollectionIntegrityException;

/** @extends AbstractCollection<CoreUserInterface> */
class CoreUserInterfaceCollection extends AbstractCollection
{
    /**
     * @param CoreUserInterface ...$elements
     *
     * @throws CollectionIntegrityException
     */
    public function __construct(
        CoreUserInterface ...$elements
    ) {
        parent::__construct(...$elements);
    }
}
