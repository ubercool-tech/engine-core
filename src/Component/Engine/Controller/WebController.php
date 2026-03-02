<?php

namespace Engine\Component\Engine\Controller;

abstract class WebController extends RequiredAuthenticationController
{
    public function render(string $viewName, array $params = []
    ) {

    }
}
