<?php

namespace Engine\Core\App\Contract;

interface ProgressOutputHandlerInterface extends OutputHandlerInterface
{
    public function progressStart(int $max): void;

    public function progressMessage(string $message): void;

    public function progressAdvance(int $steps = 1): void;

    public function progressFinish(): void;
}
