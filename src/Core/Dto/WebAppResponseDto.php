<?php

namespace Engine\Core\Dto;

readonly class WebAppResponseDto
{
    /**
     * @param array<string, string|list<string>> $headers
     */
    public function __construct(
        public mixed $body = null,
        public array $headers = [],
        public int $code = 200,
        public ?string $redirectPath = null,
    )
    {
    }
}
