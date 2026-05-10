<?php

namespace Engine\Core\Dto;

readonly class NameValueDto
{
    public function __construct(
        public string $name,
        public string|int $value,
    ) {}
}
