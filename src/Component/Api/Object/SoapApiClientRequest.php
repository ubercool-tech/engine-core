<?php

namespace Engine\Component\Api\Object;

use Engine\Component\Api\Enum\ContentTypeEnum;
use Engine\Component\Api\Enum\RequestMethodEnum;
use Engine\Component\Api\Interface\SoapApiClientRequestInterface;
use Engine\Component\Engine\Dto\NameValueDtoCollection;

readonly class SoapApiClientRequest implements SoapApiClientRequestInterface
{
    public function __construct(
        public string $url,
        public string $operation,
        public array $params = [],
        public RequestMethodEnum $requestMethod = RequestMethodEnum::POST,
        public ContentTypeEnum $contentType = ContentTypeEnum::xml,
        public ?NameValueDtoCollection $headers = null,
        public ?int $timeoutSeconds = null,
        public ?NameValueDtoCollection $soapOptions = null,
        public ?NameValueDtoCollection $wsdlOptions = null,
        public ?NameValueDtoCollection $inputHeaders = null,
    ) {}
}
