<?php

namespace Engine\Component\Engine\Object;

use Engine\Component\Engine\Abstract\AbstractCollection;
use Engine\Component\Engine\Exception\Collection\CollectionIntegrityException;
use Engine\Component\Engine\Object\Interface\UserInterface;

/** @extends AbstractCollection<UserInterface> */
class UserInterfaceCollection extends AbstractCollection
{
    /**
     * @param UserInterface ...$elements
     *
     * @throws CollectionIntegrityException
     */
    public function __construct(
        UserInterface ...$elements
    ) {
        parent::__construct(...$elements);
    }
}
