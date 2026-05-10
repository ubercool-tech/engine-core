<?php

namespace Engine\Core\Auth;

use Engine\Core\Auth\Contract\EngineUserRoleInterface;
use Engine\Core\Collection\AbstractCollection;
use Engine\Core\Collection\Exception\CollectionIntegrityException;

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
