<?php

namespace Engine\Core\Controller;

use Engine\Core\Auth\Contract\CoreAuthenticationServiceInterface;
use Engine\Core\Auth\CoreUserRoleInterfaceCollection;
use Engine\Core\Route\AppRoute;

/**
 * Extend your controller from this class to use default role-based access mechanism;
 *
 * @see CoreAuthenticationServiceInterface
 */
abstract class AvailableToParticularRolesController extends WebController
{
    /**
     * @param CoreAuthenticationServiceInterface $authenticationService
     * @param AppRoute $requestedRoute
     */
    public function __construct(
        CoreAuthenticationServiceInterface $authenticationService,
        AppRoute $requestedRoute,
    )
    {
        $allowedRoles = $this->getAllowedRoles()->getElements();
        if (!empty($allowedRoles)) {
            $identity = $authenticationService->getAuthentication();
            if (!$identity) {
                $authenticationService->notAuthenticatedCallback($requestedRoute);
            } elseif (!in_array($identity->getRole(), array_keys($allowedRoles))) {
                $authenticationService->notAuthorizedCallback($identity, $requestedRoute);
            }
        }
    }

    /**
     * @return CoreUserRoleInterfaceCollection
     */
    public abstract function getAllowedRoles(): CoreUserRoleInterfaceCollection;
}
