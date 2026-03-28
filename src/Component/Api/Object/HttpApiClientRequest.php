<?php

namespace Engine\Component\Api\Object;

use Engine\Component\Api\Enum\ContentTypeEnum;
use Engine\Component\Api\Enum\RequestMethodEnum;
use Engine\Component\Api\Interface\HttpApiClientRequestInterface;
use Engine\Component\Engine\Dto\NameValueDtoCollection;

readonly class HttpApiClientRequest implements HttpApiClientRequestInterface
{
    public function __construct(
        public string $url,
        public RequestMethodEnum $requestMethod,
        public ContentTypeEnum $contentType,
        public string|array|null $body = null,
        public ?NameValueDtoCollection $headers = null,
        public ?int $timeoutSeconds = null,
    ) {}
}
