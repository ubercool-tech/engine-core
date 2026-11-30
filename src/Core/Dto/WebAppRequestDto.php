<?php

namespace Engine\Core\Dto;

use Engine\Api\Enum\ContentTypeEnum;
use Engine\Api\Enum\RequestMethodEnum;

class WebAppRequestDto
{
    public function __construct(
        readonly public RequestMethodEnum $method,
        readonly public ContentTypeEnum $contentType,
        readonly public NameValueDtoCollection $headers,
        readonly public array $post,
        readonly public array $get,
        readonly public array $cookie,
        readonly public array $files,
        public array $actionParams = [],
        readonly public string $routeUrl = '',
        readonly public ?array $decodedJson = null,
    ) {}
}
