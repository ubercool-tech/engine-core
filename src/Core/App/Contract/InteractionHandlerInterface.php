<?php

namespace Engine\Core\App\Contract;

interface InteractionHandlerInterface
{
    public function confirm(string $message): bool;

    public function ask(string $question): string;
}
