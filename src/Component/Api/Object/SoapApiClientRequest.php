<?php

namespace Engine\Component\Api\Object;

use Engine\Component\Api\Enum\ContentTypeEnum;
use Engine\Component\Api\Enum\RequestMethodEnum;
use Engine\Component\Engine\Dto\NameValueDtoCollection;

class SoapApiClientRequest extends AbstractApiClientRequest
{
    public function __construct(
        string $url,
        public string $operation,
        public array $body = [],
        RequestMethodEnum $requestMethod = RequestMethodEnum::POST,
        ContentTypeEnum $contentType = ContentTypeEnum::xml,
        ?NameValueDtoCollection $headers = null,
        ?int $timeoutSeconds = null,
        public ?NameValueDtoCollection $soapOptions = null,
        public ?NameValueDtoCollection $wsdlOptions = null,
        public ?NameValueDtoCollection $inputHeaders = null,
    ) {
        parent::__construct(
            url: $url,
            requestMethod: $requestMethod,
            contentType: $contentType,
            headers: $headers,
            timeoutSeconds: $timeoutSeconds,
        );
    }
}
