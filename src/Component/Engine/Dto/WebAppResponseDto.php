<?php

namespace Engine\Component\Engine\Dto;

readonly class WebAppResponseDto
{
    public function __construct(
        public mixed $body = null,
        public array $headers = [],
        public int $code = 200,
        public ?string $redirectPath = null,
    ) {}
}
