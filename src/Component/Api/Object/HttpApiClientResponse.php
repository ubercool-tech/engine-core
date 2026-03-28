<?php

namespace Engine\Component\Api\Object;

use DateTimeImmutable;
use Engine\Component\Api\Enum\ContentTypeEnum;
use Engine\Component\Api\Interface\HttpApiClientResponseInterface;
use Engine\Component\Engine\Dto\NameValueDtoCollection;
use JsonException;

readonly class HttpApiClientResponse implements HttpApiClientResponseInterface
{
    public function __construct(
        public int $httpCode,
        public string $rawResponse,
        public ContentTypeEnum $contentType,
        public DateTimeImmutable $duration,
        public ?NameValueDtoCollection $headers = null,
    ) {}

    /**
     * @throws JsonException
     */
    public function getResultAsArray(): array
    {
        return json_decode($this->rawResponse, true, 512,JSON_THROW_ON_ERROR);
    }
}
