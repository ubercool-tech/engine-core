<?php

namespace Engine\Component\Trait;

use BadMethodCallException;

/**
 * Для fluent setter-ов в объектах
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
            throw new BadMethodCallException('Свойство ' .__CLASS__ . '::' . $propertyName . ' не существует');
        }
        $this->$propertyName = $propertyValue;

        return $this;
    }
}
