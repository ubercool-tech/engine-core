<?php

declare(strict_types=1);

namespace Engine\Core\App;

use Engine\Core\App\Contract\ClassResolverInterface;
use Engine\Core\App\Exception\ComponentResolveException;
use Engine\Core\ValueObject\ClassName;

final readonly class AppClassResolver implements ClassResolverInterface
{
    public function __construct(
        private AbstractApp $app,
    )
    {
    }

    /**
     * @throws ComponentResolveException
     */
    public function resolveClass(
        ClassName $className,
    ): object
    {
        return $this->app->resolveClass($className);
    }
}
