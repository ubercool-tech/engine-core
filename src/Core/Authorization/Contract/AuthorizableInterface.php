<?php

namespace Engine\Core\Authorization\Contract;

interface AuthorizableInterface
{
    public function getAuthorizationStrategy(): AuthorizationStrategyInterface;
}
