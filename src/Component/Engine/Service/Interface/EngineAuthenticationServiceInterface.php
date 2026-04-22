<?php

namespace Engine\Component\Engine\Service\Interface;

use Engine\Component\Engine\Dto\AppRouteDto;
use Engine\Component\Engine\Object\Auth\Interface\EngineUserInterface;

interface EngineAuthenticationServiceInterface
{
    /**
     * @param EngineUserInterface $user
     *
     * @return EngineUserInterface|null
     */
    public function authenticate(EngineUserInterface $user): ?EngineUserInterface;

    /**
     * @return EngineUserInterface|null
     */
    public function getAuthentication(): ?EngineUserInterface;

    /**
     * @return void
     */
    public function deAuthenticate(): void;

    /**
     * @param AppRouteDto $requestedRoute
     */
    public function notAuthenticatedCallback(AppRouteDto $requestedRoute): void;
}
