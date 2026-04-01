<?php

namespace Engine\Component\Engine\Interface;

use Engine\Component\Engine\Dto\AppRouteDto;
use Engine\Component\Engine\Object\Interface\UserInterface;

interface AuthenticationServiceInterface
{
    /**
     * @return UserInterface|null
     */
    public function getAuthentication(): ?UserInterface;

    /**
     * @param AppRouteDto $requestedRoute
     */
    public function notAuthenticatedCallback(AppRouteDto $requestedRoute): void;
}
