<?php

namespace Engine\Component\Engine\Enum;

enum ControllerTypeEnum: string
{
    case view = 'View';
    case rest = 'Rest';
    case console = 'Console';
}
