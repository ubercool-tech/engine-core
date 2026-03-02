<?php

namespace Engine\Component\Engine\Controller;

use Engine\App;
use Engine\Component\Engine\Exception\Http\UnauthorizedHttpException;
use Module\User\Dto\UserRoleCollection;

abstract class RequiredAuthenticationController
{
    public function __construct()
    {
        $allowedRoles = $this->getAllowedRoles();
        if (!empty($allowedRoles->getElements())) {
            $auth = App::$instance->auth->getAuthentication();
            if (!$auth) {
                $url = $_SERVER['REQUEST_URI'];
                if ($url !== '/View/Auth/authentication') {
                    $_SESSION['redirectUrl'] = $url;
                }
                header('Location: /View/Auth/authentication', true, 307);
            } elseif (!in_array($auth->role->value, array_keys($allowedRoles->indexBy('value')))) {
                throw new UnauthorizedHttpException();
            }
        }
    }

    public abstract  function getAllowedRoles(): UserRoleCollection;
}
