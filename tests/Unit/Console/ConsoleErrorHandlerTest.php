<?php

declare(strict_types=1);

namespace Atlas\tests\Unit\Console;

use Atlas\Console\ConsoleErrorHandler;
use Atlas\Container\ContainerInterface;
use Atlas\Logger\Contract\DebugTagStorageInterface;
use Atlas\View\ViewRendererInterface;
use Codeception\PHPUnit\TestCase;
use ReflectionProperty;

final class ConsoleErrorHandlerTest extends TestCase
{
    public function testSetModeStoresMode(): void
    {
        $handler = new ConsoleErrorHandler(
            $this->createMock(ViewRendererInterface::class),
            $this->createMock(DebugTagStorageInterface::class),
            $this->createMock(ContainerInterface::class),
        );
        $handler->setMode('json');

        $modeProperty = new ReflectionProperty(ConsoleErrorHandler::class, 'mode');

        self::assertSame('json', $modeProperty->getValue($handler));
    }
}
