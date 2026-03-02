<?php

namespace Engine\Component\Engine\Dto;

readonly class NameValueDto
{
    public function __construct(
        public string $name,
        public string $value,
    )
    {}
}
