<?php

namespace Engine\Core\Auth;

use Engine\Core\Auth\Contract\EngineUserInterface;
use Engine\Core\Collection\AbstractCollection;
use Engine\Core\Collection\Exception\CollectionIntegrityException;

/** @extends AbstractCollection<EngineUserInterface> */
class EngineUserInterfaceCollection extends AbstractCollection
{
    /**
     * @param EngineUserInterface ...$elements
     *
     * @throws CollectionIntegrityException
     */
    public function __construct(
        EngineUserInterface ...$elements
    ) {
        parent::__construct(...$elements);
    }
}
