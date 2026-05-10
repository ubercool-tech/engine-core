<?php

namespace Engine\Core\App\Contract;

use Throwable;

interface OutputHandlerInterface
{
    public function outputResponse(mixed $response): void;
}
