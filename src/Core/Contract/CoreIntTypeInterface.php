<?php

namespace Engine\Core\Contract;

interface CoreIntTypeInterface extends CoreTypeInterface
{
    /**
     * @return int
     */
    public function value(): int;
}
