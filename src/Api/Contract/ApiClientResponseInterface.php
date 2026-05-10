<?php

namespace Engine\Api\Contract;

interface ApiClientResponseInterface
{
    public function getResultAsArray(): array;
}
