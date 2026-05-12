<?php

namespace Engine\Core\Auth\Contract;

interface CoreUserRoleInterface
{
    /**
     * @return string
     */
    public function getRoleName(): string;
}
