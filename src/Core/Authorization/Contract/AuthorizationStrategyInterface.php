<?php

namespace Engine\Core\Authorization\Contract;

use Engine\Core\Dto\WebAppRequestDto;

interface AuthorizationStrategyInterface
{
    public function authorize(WebAppRequestDto $request): void;
}
