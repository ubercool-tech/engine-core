<?php

namespace Engine\Component\Engine\Object;

use Engine\Component\Engine\Abstract\AbstractCollection;
use Engine\Component\Engine\Exception\Collection\CollectionIntegrityException;
use Engine\Component\Engine\Object\Interface\UserRoleInterface;

/** @extends AbstractCollection<UserRoleInterface> */
class UserRoleInterfaceCollection extends AbstractCollection
{
    /**
     * @param UserRoleInterface ...$elements
     *
     * @throws CollectionIntegrityException
     */
    public function __construct(
        UserRoleInterface ...$elements
    ) {
        parent::__construct(...$elements);
    }
}
