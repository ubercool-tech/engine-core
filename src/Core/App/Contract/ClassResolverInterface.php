<?php

declare(strict_types=1);

namespace Engine\Core\App\Contract;

use Engine\Core\App\Exception\ComponentResolveException;
use Engine\Core\ValueObject\ClassName;

interface ClassResolverInterface
{
    /**
     * @throws ComponentResolveException
     */
    public function resolveClass(
        ClassName $className,
    ): object;
}
