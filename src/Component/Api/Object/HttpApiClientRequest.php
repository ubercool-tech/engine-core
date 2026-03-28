<?php

namespace Engine\Component\Api\Object;

use Engine\Component\Api\Enum\ContentTypeEnum;
use Engine\Component\Api\Enum\RequestMethodEnum;
use Engine\Component\Engine\Dto\NameValueDtoCollection;

class HttpApiClientRequest extends AbstractApiClientRequest
{
    public function __construct(
        public string $url,
        public RequestMethodEnum $requestMethod,
        public ContentTypeEnum $contentType,
        public string|array|null $body = null,
        public ?NameValueDtoCollection $headers = null,
        public ?int $timeoutSeconds = null,
    ) {
        parent::__construct(
            url: $url,
            requestMethod: $requestMethod,
            contentType: $contentType,
            headers: $headers,
            timeoutSeconds: $this->timeoutSeconds
        );
    }
}
