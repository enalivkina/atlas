<?php

declare(strict_types=1);

namespace Atlas\tests\Support\Container;

final class ServiceWithUnionDependency
{
    public function __construct(
        public DependencyService|SimpleService $dependency,
    ) {}
}
