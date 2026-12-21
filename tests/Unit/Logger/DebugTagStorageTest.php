<?php

declare(strict_types=1);

namespace Atlas\tests\Unit\Logger;

use Atlas\Logger\DebugTagStorage;
use Atlas\Logger\LogStateProcessor;
use Codeception\PHPUnit\TestCase;

final class DebugTagStorageTest extends TestCase
{
    public function testReturnsEmptyStringBeforeTagIsSet(): void
    {
        $storage = new DebugTagStorage();

        self::assertSame('', $storage->getTag());
    }

    public function testAllowsLoggingWithoutInitializedDebugTag(): void
    {
        $storage = new DebugTagStorage();
        $processor = new LogStateProcessor($storage, 'cli', 'ATLAS');

        $logState = $processor->process('Сообщение', 'info');

        self::assertSame('', $logState->xDebugTag);
        self::assertSame('Сообщение', $logState->toArray()['message']);
    }
}
