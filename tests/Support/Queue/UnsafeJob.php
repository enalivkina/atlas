<?php

declare(strict_types=1);

namespace Atlas\tests\Support\Queue;

final class UnsafeJob
{
    public static bool $wakeupCalled = false;

    public string $value = 'unsafe';

    public function __wakeup(): void
    {
        self::$wakeupCalled = true;
    }
}
