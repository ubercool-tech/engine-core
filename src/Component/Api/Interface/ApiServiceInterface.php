<?php

namespace Engine\Component\Api\Interface;

use Engine\Component\Api\Dto\ApiRequestDto;
use Engine\Component\Api\Dto\ApiResponseDto;

interface ApiServiceInterface
{
    public function sendRequest(ApiRequestDto $requestDto): ?ApiResponseDto;
}