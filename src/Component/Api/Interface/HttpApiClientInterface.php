<?php

namespace Engine\Component\Api\Interface;

use Engine\Component\Api\Object\HttpApiClientRequest;
use Engine\Component\Api\Object\HttpApiClientResponse;

interface HttpApiClientInterface extends ApiClientInterface
{
    public function sendRequest(HttpApiClientRequest $request): ?HttpApiClientResponse;
}
