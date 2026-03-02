<?php

namespace Engine\Component\Engine\Dto;


use Engine\Component\Api\Enum\RequestMethodEnum;

readonly class WebAppRequestDto
{
    public function __construct(
        public RequestMethodEnum $method,
        public array $post,
        public array $get,
        public array $cookie,
        public array $server,
        public array $files,
    ) {}
}
