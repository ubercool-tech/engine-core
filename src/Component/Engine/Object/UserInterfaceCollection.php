<?php

namespace Engine\Component\Engine\Object;

use Engine\Component\Engine\Abstract\AbstractCollection;
use Engine\Component\Engine\Object\Interface\UserInterface;

class UserInterfaceCollection extends AbstractCollection
{
    public function __construct(
        UserInterface ...$elements
    ) {
        parent::__construct(...$elements);
    }
}
