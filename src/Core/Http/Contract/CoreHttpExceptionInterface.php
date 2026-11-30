<?php

namespace Engine\Core\Http\Contract;

use Engine\Core\Dto\NameValueDtoCollection;

interface CoreHttpExceptionInterface
{
    /**
     * @return int
     */
    public function getStatusCode(): int;

    /**
     * @return NameValueDtoCollection
     */
    public function getHeaders(): NameValueDtoCollection;

    /**
     * @return array
     */
    public function getResponse(): array;
}