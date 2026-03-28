<?php

namespace Engine\Component\Api\Object;

use DateTimeImmutable;
use Engine\Component\Api\Enum\ContentTypeEnum;
use Engine\Component\Engine\Dto\NameValueDtoCollection;

class SoapApiClientResponse extends AbstractApiClientResponse
{
    public function __construct(
        int $httpCode,
        string $rawResponse,
        ContentTypeEnum $contentType,
        DateTimeImmutable $duration,
        ?NameValueDtoCollection $headers = null,
        public mixed $parsedBody = null,
        public ?array $outputHeaders = null,
    ) {
        parent::__construct(
            httpCode: $httpCode,
            rawResponse: $rawResponse,
            contentType: $contentType,
            duration: $duration,
            headers: $headers,
        );
    }

    /**
     * @return bool[]|float[]|int[]|string[]
     */
    public function getResultAsArray(): array
    {
        return $this->normalize($this->parsedBody);
    }

    /**
     * @param mixed $data
     * @return array|bool[]|float[]|int[]|string[]
     */
    private function normalize(mixed $data): array
    {
        if ($data === null) {
            return [];
        }

        if (is_scalar($data)) {
            return ['value' => $data];
        }

        if (is_array($data)) {
            return array_map(
                fn ($item) => is_object($item) || is_array($item)
                    ? $this->normalize($item)
                    : $item,
                $data
            );
        }

        return array_map(
            fn ($item) => is_object($item) || is_array($item)
                ? $this->normalize($item)
                : $item,
            get_object_vars($data)
        );
    }
}
