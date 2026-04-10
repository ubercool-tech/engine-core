<?php

namespace Engine\Component\Engine\Dto;

use Engine\Component\Api\Enum\ContentTypeEnum;
use Engine\Component\Api\Enum\RequestMethodEnum;

readonly class WebAppRequestDto
{
    public function __construct(
        public RequestMethodEnum $method,
        public ContentTypeEnum $contentType,
        public array $post,
        public array $get,
        public array $cookie,
        public array $files,
        public ?array $decodedJson = null
    ) {}
}
