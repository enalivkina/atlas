<?php

declare(strict_types=1);

namespace Atlas\tests\Support\Container;

final class ServiceWithRequiredScalarAndDependency
{
    public function __construct(
        public string $name,
        public DependencyService $dependency,
    ) {}
}
