<?php

namespace Engine\Core\App\Contract;

interface OutputHandlerInterface
{
    public function outputResponse(mixed $response): void;
}
