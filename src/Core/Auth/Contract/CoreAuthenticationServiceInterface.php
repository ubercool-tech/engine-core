<?php

namespace Engine\Core\Auth\Contract;

use Engine\Core\Route\AppRoute;

interface CoreAuthenticationServiceInterface
{
    /**
     * @param CoreUserInterface $user
     *
     * @return CoreUserInterface|null
     */
    public function authenticate(CoreUserInterface $user): ?CoreUserInterface;

    /**
     * @return CoreUserInterface|null
     */
    public function getAuthentication(): ?CoreUserInterface;

    /**
     * @return void
     */
    public function deAuthenticate(): void;

    /**
     * @param AppRoute $requestedRoute
     */
    public function notAuthenticatedCallback(AppRoute $requestedRoute): void;

    /**
     * @param CoreUserInterface $user
     * @param AppRoute $requestedRoute
     *
     * @return void
     */
    public function notAuthorizedCallback(CoreUserInterface $user, AppRoute $requestedRoute): void;
}
