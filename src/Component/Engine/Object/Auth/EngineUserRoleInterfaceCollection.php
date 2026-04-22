<?php

namespace Engine\Component\Engine\Object\Auth;

use Engine\Component\Engine\Abstract\AbstractCollection;
use Engine\Component\Engine\Exception\Collection\CollectionIntegrityException;
use Engine\Component\Engine\Object\Auth\Interface\EngineUserRoleInterface;

/** @extends AbstractCollection<EngineUserRoleInterface> */
class EngineUserRoleInterfaceCollection extends AbstractCollection
{
    /**
     * @param EngineUserRoleInterface ...$elements
     *
     * @throws CollectionIntegrityException
     */
    public function __construct(
        EngineUserRoleInterface ...$elements
    ) {
        parent::__construct(...$elements);
    }
}
