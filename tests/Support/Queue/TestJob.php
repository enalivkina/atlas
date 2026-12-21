<?php

declare(strict_types=1);

namespace Atlas\tests\Support\Queue;

use Atlas\Container\ContainerInterface;
use Atlas\Queue\JobInterface;

final class TestJob implements JobInterface
{
    public mixed $nested = null;

    public function __construct(public string $value = '') {}

    public function doJob(ContainerInterface $container): void {}
}
