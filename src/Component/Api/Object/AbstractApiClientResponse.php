<?php

namespace Engine\Component\Api\Object;

use DateTimeImmutable;
use Engine\Component\Api\Enum\ContentTypeEnum;
use Engine\Component\Api\Interface\ApiClientResponseInterface;
use Engine\Component\Engine\Dto\NameValueDtoCollection;

abstract class AbstractApiClientResponse implements ApiClientResponseInterface
{
    public function __construct(
        public int $httpCode,
        public string $rawResponse,
        public ContentTypeEnum $contentType,
        public DateTimeImmutable $duration,
        public ?NameValueDtoCollection $headers = null,
    ) {}
}