<?php

namespace Engine\Api\Contract;

use Engine\Api\Structure\HttpApiClientRequest;
use Engine\Api\Structure\HttpApiClientResponse;

interface HttpApiClientInterface extends ApiClientInterface
{
    public function sendRequest(HttpApiClientRequest $request): ?HttpApiClientResponse;
}
