<?php

namespace Engine\Core\Auth\Contract;

interface EngineUserRoleInterface
{
    /**
     * @return string
     */
    public function getRoleName(): string;
}
