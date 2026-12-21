<?php

declare(strict_types=1);

namespace Atlas\tests\Support\Container;

use Atlas\Container\DIContainer;
use ReflectionProperty;

trait ResetsContainerSingleton
{
    protected function resetContainer(): void
    {
        $property = new ReflectionProperty(DIContainer::class, 'instance');
        $property->setValue(null, null);
    }
}
