<?php

namespace Engine\Component\Engine\Controller;

use Engine\Component\Engine\Dto\AppRouteDto;
use Engine\Component\Engine\Exception\Http\UnauthorizedHttpException;
use Engine\Component\Engine\Interface\AuthenticationServiceInterface;
use Engine\Component\Engine\Object\UserRoleInterfaceCollection;

abstract class OpenToParticularRoleController
{
    /**
     * @throws UnauthorizedHttpException
     */
    public function __construct(
        AuthenticationServiceInterface $authenticationService,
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
     * @return UserRoleInterfaceCollection
     */
    public abstract  function getAllowedRoles(): UserRoleInterfaceCollection;
}
