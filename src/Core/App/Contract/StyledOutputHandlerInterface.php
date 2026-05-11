<?php

namespace Engine\Core\App\Contract;

interface StyledOutputHandlerInterface extends OutputHandlerInterface
{
    public function displayInfo(string $message): void;

    public function displayError(string $message): void;
}
