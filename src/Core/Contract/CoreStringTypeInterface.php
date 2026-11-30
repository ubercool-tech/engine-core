<?php

namespace Engine\Core\Contract;

interface CoreStringTypeInterface extends CoreTypeInterface
{
    /**
     * @return string
     */
    public function value(): string;
}
