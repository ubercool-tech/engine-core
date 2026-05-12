<?php

namespace Engine\Core\Http\Exception;

class NotFoundHttpException extends CoreHttpException
{

    /**
     * @return int
     */
    public function getStatusCode(): int
    {
        return 404;
    }
}
