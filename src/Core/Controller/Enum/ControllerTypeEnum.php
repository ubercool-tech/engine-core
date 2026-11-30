<?php

namespace Engine\Core\Controller\Enum;

use Engine\Core\Controller\Contract\ControllerTypeInterface;

enum ControllerTypeEnum: string implements ControllerTypeInterface
{
    case view = 'View';
    case rest = 'Rest';
    case console = 'Console';

    public function value(): string
    {
        return $this->value;
    }

    public function name(): string
    {
        return $this->name;
    }
}
