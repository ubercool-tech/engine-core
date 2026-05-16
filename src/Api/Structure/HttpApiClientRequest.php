<?php

namespace Engine\Api\Structure;

use Engine\Api\Enum\ContentTypeEnum;
use Engine\Api\Enum\RequestMethodEnum;
use Engine\Api\Contract\HttpApiClientRequestInterface;
use Engine\Core\Dto\NameValueDtoCollection;

readonly class HttpApiClientRequest implements HttpApiClientRequestInterface
{
    public function __construct(
        public string $url,
        public RequestMethodEnum $requestMethod = RequestMethodEnum::GET,
        public ContentTypeEnum $contentType = ContentTypeEnum::undefined,
        public string|array|null $body = null,
        public ?NameValueDtoCollection $headers = null,
        public ?int $timeoutSeconds = null,
    ) {}
}
