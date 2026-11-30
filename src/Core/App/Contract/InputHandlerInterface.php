<?php

namespace Engine\Core\App\Contract;

interface InputHandlerInterface
{
    public function readInput(): array;
}
