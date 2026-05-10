<?php

namespace Engine\Core\Controller;

use Engine\Core\Auth\Contract\EngineAuthenticationServiceInterface;
use Engine\Core\Auth\EngineUserRoleInterfaceCollection;
use Engine\Core\Http\UnauthorizedHttpException;
use Engine\Core\Route\AppRoute;

abstract class AvailableToParticularRoleController
{
    /**
     * @param EngineAuthenticationServiceInterface $authenticationService
     * @param AppRoute $requestedRoute
     *
     * @throws UnauthorizedHttpException
     */
    public function __construct(
        EngineAuthenticationServiceInterface $authenticationService,
        AppRoute $requestedRoute,
    )
    {
        $allowedRoles = $this->getAllowedRoles();
        if (!empty($allowedRoles->getElements())) {
            $auth = $authenticationService->getAuthentication();
            if (!$auth) {
                $authenticationService->notAuthenticatedCallback($requestedRoute);
            } elseif (!in_array($auth->getRole(), array_keys($allowedRoles->getElements()))) {
                throw new UnauthorizedHttpException();
            }
        }
    }

    /**
     * @return EngineUserRoleInterfaceCollection
     */
    public abstract function getAllowedRoles(): EngineUserRoleInterfaceCollection;
}
