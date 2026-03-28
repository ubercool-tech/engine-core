<?php

namespace Engine\Component\Api\Interface;

use Engine\Component\Logger\Dto\LogMessage;

interface ApiClientInterface
{
    public function getLastError(): ?LogMessage;
}
