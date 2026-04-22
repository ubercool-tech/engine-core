<?php

namespace Engine\Component\Engine\Controller;

use Engine\Component\Engine\Dto\AppRouteDto;
use Engine\Component\Engine\Exception\Http\UnauthorizedHttpException;
use Engine\Component\Engine\Object\Auth\EngineUserRoleInterfaceCollection;
use Engine\Component\Engine\Service\Interface\EngineAuthenticationServiceInterface;

abstract class AvailableToParticularRoleController
{
    /**
     * @param EngineAuthenticationServiceInterface $authenticationService
     * @param AppRouteDto $requestedRoute
     *
     * @throws UnauthorizedHttpException
     */
    public function __construct(
        EngineAuthenticationServiceInterface $authenticationService,
        AppRouteDto $requestedRoute,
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
