<?php

namespace Engine\Component\Engine\Object\Auth;

use Engine\Component\Engine\Abstract\AbstractCollection;
use Engine\Component\Engine\Exception\Collection\CollectionIntegrityException;
use Engine\Component\Engine\Object\Auth\Interface\EngineUserInterface;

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
