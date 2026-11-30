<?php

namespace Engine\Api\Contract;

use Engine\Api\Exception\CoreApiException;

interface ApiClientInterface
{
    public function getLastError(): ?CoreApiException;
}
