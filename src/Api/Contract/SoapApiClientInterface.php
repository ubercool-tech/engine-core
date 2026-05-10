<?php

namespace Engine\Api\Contract;

use Engine\Api\Structure\SoapApiClientRequest;

interface SoapApiClientInterface extends ApiClientInterface
{
    public function sendRequest(SoapApiClientRequest $request): ?SoapApiClientResponseInterface;
}
