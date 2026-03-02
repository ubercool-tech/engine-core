<?php

namespace Engine\Component\Api\Service;

use Engine\Component\Api\Dto\ApiRequestDto;
use Engine\Component\Api\Dto\ApiResponseDto;
use Engine\Component\Api\Interface\ApiServiceInterface;

abstract class AbstractApiService implements ApiServiceInterface
{
    abstract public function sendRequest(ApiRequestDto $requestDto): ?ApiResponseDto;
}