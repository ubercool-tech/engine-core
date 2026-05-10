<?php

namespace Engine\Api\Contract;

use Engine\Logger\Structure\LogMessage;

interface ApiClientInterface
{
    public function getLastError(): ?LogMessage;
}
