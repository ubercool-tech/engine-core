<?php

namespace Engine\Api\Structure;

use Engine\Api\Enum\ContentTypeEnum;
use Engine\Api\Contract\HttpApiClientResponseInterface;
use Engine\Core\Dto\NameValueDtoCollection;
use JsonException;

readonly class HttpApiClientResponse implements HttpApiClientResponseInterface
{
    public function __construct(
        public int $httpCode,
        public string $rawResponse,
        public ContentTypeEnum $contentType,
        public float $duration,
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
