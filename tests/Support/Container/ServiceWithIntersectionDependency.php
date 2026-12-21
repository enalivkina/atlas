<?php

declare(strict_types=1);

namespace Atlas\tests\Support\Container;

use Atlas\Container\ContainerInterface;

final class ServiceWithIntersectionDependency
{
    public function __construct(
        public LoggerInterfaceMock&ContainerInterface $dependency,
    ) {}
}
