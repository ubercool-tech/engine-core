<?php

namespace Engine\Core\Dto;

use Engine\Api\Enum\ContentTypeEnum;
use Engine\Api\Enum\RequestMethodEnum;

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
