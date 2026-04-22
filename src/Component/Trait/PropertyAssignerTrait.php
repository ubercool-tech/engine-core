<?php

namespace Engine\Component\Trait;

use BadMethodCallException;

/**
 * Fluent setters
 */
trait PropertyAssignerTrait
{
    /**
     * @param string $propertyName
     * @param mixed $propertyValue
     *
     * @return $this
     */
    public function assignAndReturn(string $propertyName, mixed $propertyValue): static
    {
        if (!property_exists($this, $propertyName)) {
            throw new BadMethodCallException('Property ' .__CLASS__ . '::' . $propertyName . ' is not exists');
        }
        $this->$propertyName = $propertyValue;

        return $this;
    }
}
