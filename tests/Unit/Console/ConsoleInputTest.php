<?php

declare(strict_types=1);

namespace Atlas\tests\Unit\Console;

use Atlas\Console\ConsoleInput;
use Atlas\Console\Contract\ConsoleCommandInterface;
use Atlas\Container\DIContainer;
use Atlas\EventDispatcher\EventDispatcher;
use Atlas\tests\Support\Container\ResetsContainerSingleton;
use Codeception\PHPUnit\TestCase;
use InvalidArgumentException;

final class ConsoleInputTest extends TestCase
{
    use ResetsContainerSingleton;

    private array|false $previousArgv;

    protected function setUp(): void
    {
        $this->resetContainer();
        $this->previousArgv = $_SERVER['argv'] ?? false;
    }

    protected function tearDown(): void
    {
        if ($this->previousArgv === false) {
            unset($_SERVER['argv']);
        } else {
            $_SERVER['argv'] = $this->previousArgv;
        }

        $this->resetContainer();
    }

    public function testOptionalArgumentWithoutDefaultIsNotSet(): void
    {
        $input = $this->bindCommand('test:run {value?}');

        self::assertFalse($input->hasArgument('value'));
        $this->expectException(InvalidArgumentException::class);
        $input->getArgument('value');
    }

    public function testOptionalArgumentUsesDefaultValue(): void
    {
        $input = $this->bindCommand('test:run {value?=fallback}');

        self::assertTrue($input->hasArgument('value'));
        self::assertSame('fallback', $input->getArgument('value'));
    }

    public function testProvidedOptionalArgumentValueIsUsed(): void
    {
        $input = $this->bindCommand('test:run {value?}', ['provided']);

        self::assertTrue($input->hasArgument('value'));
        self::assertSame('provided', $input->getArgument('value'));
    }

    private function bindCommand(string $signature, array $arguments = []): ConsoleInput
    {
        $_SERVER['argv'] = array_merge(['atlas', 'test:run'], $arguments);
        $container = DIContainer::create();
        $input = new ConsoleInput($container, new EventDispatcher($container));
        $command = new class implements ConsoleCommandInterface {
            public static string $signature = '';

            public static function getSignature(): string
            {
                return self::$signature;
            }

            public static function getDescription(): string
            {
                return 'Тестовая команда';
            }

            public function execute(): void {}

            public function isHidden(): bool
            {
                return false;
            }
        };
        $command::$signature = $signature;
        $input->bindDefinitions($command);

        return $input;
    }
}
