<?php

namespace Engine\Core\Auth;

use Engine\Core\Auth\Contract\CoreUserRoleInterface;
use Engine\Core\Collection\AbstractCollection;
use Engine\Core\Collection\Exception\CollectionIntegrityException;

/** @extends AbstractCollection<CoreUserRoleInterface> */
class CoreUserRoleInterfaceCollection extends AbstractCollection
{
    /**
     * @param CoreUserRoleInterface ...$elements
     *
     * @throws CollectionIntegrityException
     */
    public function __construct(
        CoreUserRoleInterface ...$elements
    ) {
        parent::__construct(...$elements);
    }
}
