<?php

namespace Engine\Component\Api\Dto;

use Engine\Component\Api\Enum\ContentTypeEnum;
use Engine\Component\Api\Enum\RequestMethodEnum;
use Engine\Component\Engine\Dto\NameValueDtoCollection;

readonly class ApiRequestDto
{
    public function __construct(
        public string $url,
        public RequestMethodEnum $requestMethod,
        public string|array|null $body = null,
        public ?ContentTypeEnum $contentType = null,
        public ?NameValueDtoCollection $headers = null,
        public ?int $timeoutSeconds = null,
    ) {}
}
