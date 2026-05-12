<?php

namespace Engine\Core\Config;

use Engine\Core\Collection\AbstractCollection;
use Engine\Core\Collection\Exception\CollectionIntegrityException;

/** @extends AbstractCollection<Configurable> */
class ConfigurableCollection extends AbstractCollection
{
    /**
     * @param Configurable ...$elements
     *
     * @throws CollectionIntegrityException
     */
    public function __construct(
        Configurable ...$elements,
    ) {
        parent::__construct(...$elements);
    }

    /**
     * @param string $interfaceName
     *
     * @return self
     * @throws CollectionIntegrityException
     */
    public function filterByInterface(string $interfaceName): self
    {
        $filtered = [];
        foreach ($this->elements as $registeredComponent) {
            if (is_subclass_of($registeredComponent->class, $interfaceName)) {
                $filtered[] = $registeredComponent;
            }
        }

        return new self(...$filtered);
    }
}
