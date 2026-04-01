<?php

namespace Engine\Component\Engine\Object;

use Engine\Component\Engine\Abstract\AbstractCollection;
use Engine\Component\Engine\Object\Interface\UserRoleInterface;

class UserRoleInterfaceCollection extends AbstractCollection
{
    public function __construct(
        UserRoleInterface ...$elements
    ) {
        parent::__construct(...$elements);
    }
}
