<?php

declare(strict_types=1);

namespace Atlas\tests\Unit\Http\ErrorHandler;

use Atlas\Container\DIContainer;
use Atlas\Http\ErrorHandler\HttpErrorHandler;
use Atlas\Http\ErrorHandler\Strategy\HtmlRenderingStrategy;
use Atlas\Logger\Contract\DebugTagStorageInterface;
use Atlas\Logger\DebugTagStorage;
use Atlas\tests\Support\Container\ResetsContainerSingleton;
use Atlas\View\View;
use Atlas\View\ViewRendererInterface;
use Codeception\PHPUnit\TestCase;

final class HttpErrorHandlerTest extends TestCase
{
    use ResetsContainerSingleton;

    private string|false $previousAppDebug;

    protected function setUp(): void
    {
        $this->resetContainer();
        $this->previousAppDebug = getenv('APP_DEBUG');
        putenv('APP_DEBUG=0');
    }

    protected function tearDown(): void
    {
        if ($this->previousAppDebug === false) {
            putenv('APP_DEBUG');
        } else {
            putenv('APP_DEBUG=' . $this->previousAppDebug);
        }

        $this->resetContainer();
    }

    public function testRendersInternalErrorWithoutLeakingMessage(): void
    {
        $container = DIContainer::create();
        $debugTagStorage = new DebugTagStorage();
        $view = new View(dirname(__DIR__, 4) . '/src/Http/ErrorHandler');

        $container->registerSingleton(
            DebugTagStorageInterface::class,
            static fn() => $debugTagStorage,
        );
        $container->registerSingleton(
            ViewRendererInterface::class,
            static fn() => $view,
        );

        $errorHandler = new HttpErrorHandler($view, $debugTagStorage, $container);
        $body = $errorHandler->handle(new \RuntimeException('internal secret'));

        self::assertStringContainsString('Произошла внутренняя ошибка сервера', $body);
        self::assertStringNotContainsString('internal secret', $body);
    }

    public function testJsonErrorHidesInternalMessageWhenDebugDisabled(): void
    {
        $errorHandler = $this->createErrorHandler();
        $errorHandler->setMode('json');

        $body = $errorHandler->handle(new \RuntimeException('internal secret'));
        $data = json_decode($body, true, flags: JSON_THROW_ON_ERROR);

        self::assertSame('Внутренняя ошибка сервера', $data['message']);
        self::assertStringNotContainsString('internal secret', $body);
    }

    public function testJsonErrorShowsInternalMessageWhenAppDebugEnabled(): void
    {
        putenv('APP_DEBUG=1');
        $errorHandler = $this->createErrorHandler();
        $errorHandler->setMode('json');

        $body = $errorHandler->handle(new \RuntimeException('internal secret'));
        $data = json_decode($body, true, flags: JSON_THROW_ON_ERROR);

        self::assertSame('internal secret', $data['message']);
    }

    public function testHtmlDebugDataIsEscaped(): void
    {
        putenv('APP_DEBUG=1');
        $errorHandler = $this->createErrorHandler();

        $body = $errorHandler->handle(new \RuntimeException('<script>alert(1)</script>'));

        self::assertStringNotContainsString('<script>alert(1)</script>', $body);
        self::assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $body);
    }

    public function testHtmlStrategyUsesAppDebugInsteadOfDebug(): void
    {
        $previousDebug = getenv('DEBUG');
        $capturingView = new class implements ViewRendererInterface {
            public array $params = [];

            public function render(string $view, array $params = []): string
            {
                $this->params = $params;

                return '';
            }

            public function setBasePath(string $path): void {}
        };

        try {
            putenv('DEBUG=1');
            putenv('APP_DEBUG=0');
            $strategy = new HtmlRenderingStrategy(new DebugTagStorage(), $capturingView);
            $strategy->execute(new \RuntimeException('secret'));
            self::assertFalse($capturingView->params['showTrace']);

            putenv('APP_DEBUG=1');
            putenv('DEBUG=0');
            $strategy->execute(new \RuntimeException('secret'));
            self::assertTrue($capturingView->params['showTrace']);
        } finally {
            if ($previousDebug === false) {
                putenv('DEBUG');
            } else {
                putenv('DEBUG=' . $previousDebug);
            }
        }
    }

    private function createErrorHandler(): HttpErrorHandler
    {
        $container = DIContainer::create();
        $debugTagStorage = new DebugTagStorage();
        $view = new View(dirname(__DIR__, 4) . '/src/Http/ErrorHandler');

        $container->registerSingleton(
            DebugTagStorageInterface::class,
            static fn() => $debugTagStorage,
        );
        $container->registerSingleton(
            ViewRendererInterface::class,
            static fn() => $view,
        );

        return new HttpErrorHandler($view, $debugTagStorage, $container);
    }
}
