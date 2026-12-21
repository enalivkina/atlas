<?php

declare(strict_types=1);

namespace Atlas\tests\Unit\Console;

use Atlas\Common\AliasManager;
use Atlas\Common\Contract\ErrorHandlerInterface;
use Atlas\ConfigurationStorage\ConfigurationStorageInterface;
use Atlas\Console\AnsiConsoleOutput;
use Atlas\Console\ConsoleInput;
use Atlas\Console\ConsoleKernel;
use Atlas\Console\Contract\ConsoleInputInterface;
use Atlas\Console\Contract\ConsoleKernelInterface;
use Atlas\Console\Contract\ConsoleOutputInterface;
use Atlas\Console\Plugin\CommandHelpOptionPlugin;
use Atlas\Container\DIContainer;
use Atlas\EventDispatcher\EventDispatcher;
use Atlas\EventDispatcher\Contract\EventDispatcherInterface;
use Atlas\Logger\Contract\LoggerInterface;
use Atlas\tests\Support\Container\ResetsContainerSingleton;
use Codeception\PHPUnit\TestCase;

final class ConsoleKernelTest extends TestCase
{
    use ResetsContainerSingleton;

    private array|false $previousArgv;

    protected function setUp(): void
    {
        $this->resetContainer();
        $this->previousArgv = $_SERVER['argv'] ?? false;
        $_SERVER['argv'] = ['atlas', 'kernel:list', '--help'];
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

    public function testDefaultListCommandRunsWithDefaultOption(): void
    {
        $container = DIContainer::create();
        $stdout = fopen('php://memory', 'r+');
        $stderr = fopen('php://memory', 'r+');
        $output = new AnsiConsoleOutput($container, $stdout, $stderr);
        $input = new ConsoleInput($container, new EventDispatcher($container));
        $input->addDefaultOption('help', 'Вывод информации о команде');

        $configuration = $this->createMock(ConfigurationStorageInterface::class);
        $configuration->method('get')->willReturn([
            '@framework' => 'src',
            '@app' => 'tests/Support',
            '@modules' => 'src',
        ]);
        $errorHandler = $this->createMock(ErrorHandlerInterface::class);
        $errorHandler->method('handle')->willReturnCallback(
            static fn(\Throwable $throwable): string => (string) $throwable,
        );

        $kernel = new ConsoleKernel(
            $container,
            $input,
            $output,
            $this->createMock(LoggerInterface::class),
            $errorHandler,
            new AliasManager($configuration),
            'Atlas',
            '0.1.1',
        );

        $container->registerSingleton(ConsoleInputInterface::class, static fn() => $input);
        $container->registerSingleton(ConsoleOutputInterface::class, static fn() => $output);
        $container->registerSingleton(ConsoleKernelInterface::class, static fn() => $kernel);

        $exitCode = $kernel->handle();

        rewind($stderr);
        $errorText = (string) stream_get_contents($stderr);
        self::assertSame(0, $exitCode, $errorText);
        self::assertTrue($input->getOptionValue('help'));

        rewind($stdout);
        $text = (string) stream_get_contents($stdout);
        self::assertStringContainsString('Доступные команды:', $text);
        self::assertStringContainsString('--help', $text);

        fclose($stdout);
        fclose($stderr);
    }

    public function testHelpOptionPrintsHelpAndReturnsSuccess(): void
    {
        $container = DIContainer::create();
        $stdout = fopen('php://memory', 'r+');
        $stderr = fopen('php://memory', 'r+');
        $output = new AnsiConsoleOutput($container, $stdout, $stderr);
        $dispatcher = new EventDispatcher($container);
        $input = new ConsoleInput($container, $dispatcher);
        $configuration = $this->createMock(ConfigurationStorageInterface::class);
        $configuration->method('get')->willReturn([
            '@framework' => 'src',
            '@app' => 'tests/Support',
            '@modules' => 'src',
        ]);
        $kernel = new ConsoleKernel(
            $container,
            $input,
            $output,
            $this->createMock(LoggerInterface::class),
            $this->createMock(ErrorHandlerInterface::class),
            new AliasManager($configuration),
            'Atlas',
            '0.1.1',
        );
        $container->registerSingleton(ConsoleInputInterface::class, static fn() => $input);
        $container->registerSingleton(ConsoleOutputInterface::class, static fn() => $output);
        $container->registerSingleton(ConsoleKernelInterface::class, static fn() => $kernel);
        $container->registerSingleton(EventDispatcherInterface::class, static fn() => $dispatcher);
        $input->addPlugins([CommandHelpOptionPlugin::class]);

        $exitCode = $kernel->handle();

        rewind($stdout);
        $text = (string) stream_get_contents($stdout);
        rewind($stderr);
        $errorText = (string) stream_get_contents($stderr);

        self::assertSame(0, $exitCode, $errorText);
        self::assertSame('', $errorText);
        self::assertTrue($input->getOptionValue('help'));
        self::assertStringContainsString('Вызов:', $text);
        self::assertStringContainsString('Опции:', $text);
        self::assertStringNotContainsString('Доступные команды:', $text);

        fclose($stdout);
        fclose($stderr);
    }
}
