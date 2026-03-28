<?php

namespace Engine\Component\Api\Interface;

use Engine\Component\Logger\Dto\LogMessage;

interface ApiClientInterface
{
    public function sendRequest(ApiClientRequestInterface $request): ?ApiClientResponseInterface;

    public function getLastError(): ?LogMessage;
}
