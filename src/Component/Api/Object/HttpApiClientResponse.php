<?php

namespace Engine\Component\Api\Object;

use JsonException;

class HttpApiClientResponse extends AbstractApiClientResponse
{
    /**
     * @throws JsonException
     */
    public function getResultAsArray(): array
    {
        return json_decode($this->rawResponse, true, 512,JSON_THROW_ON_ERROR);
    }
}
