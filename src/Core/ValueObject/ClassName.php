<?php

namespace Engine\Core\ValueObject;

use InvalidArgumentException;

readonly class ClassName
{
    /**
     * @param class-string $value
     */
    public function __construct(
        public string $value,
    ) {
        if (!class_exists($value) && !interface_exists($value)) {
            throw new InvalidArgumentException(
                sprintf(
                    'Class or interface "%s" does not exist.',
                    $value,
                )
            );
        }
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
