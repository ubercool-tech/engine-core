<?php

namespace Engine\Core\Enum;

enum ControllerTypeEnum: string
{
    case view = 'View';
    case rest = 'Rest';
    case console = 'Console';
}
