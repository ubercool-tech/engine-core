<?php

namespace Engine\Component\Api\Interface;

use Engine\Component\Api\Object\SoapApiClientRequest;

interface SoapApiClientInterface extends ApiClientInterface
{
    public function sendRequest(SoapApiClientRequest $request): ?SoapApiClientResponseInterface;
}
