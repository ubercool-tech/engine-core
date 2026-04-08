<?php

namespace Engine\Component\Api\Object;

use DateTimeImmutable;
use Engine\Component\Api\Enum\ContentTypeEnum;
use Engine\Component\Api\Enum\ResponseCodeEnum;
use Engine\Component\Api\Interface\SoapApiClientResponseInterface;
use Engine\Component\Engine\Dto\NameValueDtoCollection;

readonly class SoapApiClientResponse implements SoapApiClientResponseInterface
{
    public function __construct(
        public ResponseCodeEnum $httpCode,
        public string $rawRequest,
        public string $rawResponse,
        public ContentTypeEnum $contentType,
        public DateTimeImmutable $duration,
        public mixed $parsedBody = null,
        public NameValueDtoCollection $headers = new NameValueDtoCollection(),
        public NameValueDtoCollection $outputHeaders = new NameValueDtoCollection(),
    ) {}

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
