<?php

namespace Engine\Core\Http\Exception;

use Engine\Core\App\Exception\CoreException;
use Engine\Core\Dto\NameValueDtoCollection;
use Engine\Core\Http\Contract\CoreHttpExceptionInterface;

/**
 * Default extensions point for application exceptions
 */
abstract class CoreHttpException extends CoreException implements CoreHttpExceptionInterface
{
    /**
     * @return int
     */
    abstract public function getStatusCode(): int;

    /**
     * @return NameValueDtoCollection
     */
    public function getHeaders(): NameValueDtoCollection
    {
        return new NameValueDtoCollection();
    }

    /**
     * @return array
     */
    public function getResponse(): array
    {
        return ['message' => $this->getMessage()];
    }

    /**
     * @return bool
     */
    public function isReportable(): bool
    {
        return false;
    }
}
