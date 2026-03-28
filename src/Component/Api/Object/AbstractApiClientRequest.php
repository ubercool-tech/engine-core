<?php

namespace Engine\Component\Api\Object;

use Engine\Component\Api\Enum\ContentTypeEnum;
use Engine\Component\Api\Enum\RequestMethodEnum;
use Engine\Component\Api\Interface\ApiClientRequestInterface;
use Engine\Component\Engine\Dto\NameValueDtoCollection;

abstract class AbstractApiClientRequest implements ApiClientRequestInterface
{
    public function __construct(
        public string $url,
        public RequestMethodEnum $requestMethod,
        public ContentTypeEnum $contentType,
        public ?NameValueDtoCollection $headers = null,
        public ?int $timeoutSeconds = null,
    ) {}
}
