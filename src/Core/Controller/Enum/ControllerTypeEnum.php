<?php

namespace Engine\Core\Controller\Enum;

use Engine\Core\Contract\CoreStringTypeInterface;

enum ControllerTypeEnum: string implements CoreStringTypeInterface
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
