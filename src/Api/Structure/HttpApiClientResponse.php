<?php

namespace Engine\Api\Structure;

use Engine\Api\Enum\ContentTypeEnum;
use Engine\Api\Contract\HttpApiClientResponseInterface;
use Engine\Api\Exception\CoreApiException;
use Engine\Core\Dto\NameValueDtoCollection;
use Engine\Helper\ObjectHelper;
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
     * @throws CoreApiException
     */
    public function getResultAsArray(): array
    {
        try {
            return json_decode($this->rawResponse, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new CoreApiException(
                message: 'HttpApiClient JSON decode error',
                sourceClass: self::class,
                previous: $exception,
                context: ObjectHelper::getAsArray($this),
            );
        }
    }
}
