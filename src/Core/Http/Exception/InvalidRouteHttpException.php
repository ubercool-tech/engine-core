<?php

namespace Engine\Core\Http\Exception;

class InvalidRouteHttpException extends CoreHttpException
{
    /**
     * @return int
     */
    public function getStatusCode(): int
    {
        return 500;
    }
}
