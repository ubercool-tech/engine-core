<?php

namespace Engine\Core\Auth\Contract;
use Engine\Core\Route\AppRoute;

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
     * @param AppRoute $requestedRoute
     */
    public function notAuthenticatedCallback(AppRoute $requestedRoute): void;
}
