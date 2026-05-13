<?php

namespace Engine\Core\Http\Contract;

use Engine\Core\App\Exception\CoreException;
use Engine\Core\Dto\NameValueDtoCollection;

interface CoreHttpExceptionInterface extends CoreException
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