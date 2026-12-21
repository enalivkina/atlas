<?php

declare(strict_types=1);

namespace Atlas\tests\Unit\Http;

use Atlas\Common\Contract\ErrorHandlerInterface;
use Atlas\Container\DIContainer;
use Atlas\EventDispatcher\EventDispatcher;
use Atlas\Http\HttpKernel;
use Atlas\Http\Response;
use Atlas\Http\Router\Router;
use Atlas\Http\ServerRequest;
use Atlas\Http\Stream;
use Atlas\Http\Uri;
use Atlas\Logger\Contract\LoggerInterface;
use Atlas\tests\Support\Container\ResetsContainerSingleton;
use Atlas\Validator\Validator;
use Codeception\PHPUnit\TestCase;
use Psr\Http\Message\ServerRequestInterface;

final class HttpKernelIntegrationTest extends TestCase
{
    use ResetsContainerSingleton;

    protected function setUp(): void
    {
        $this->resetContainer();
    }

    protected function tearDown(): void
    {
        $this->resetContainer();
    }

    public function testHandlesRouteThroughRealRouter(): void
    {
        $container = DIContainer::create();
        $router = $this->createRouter($container);
        $router->get('/hello/{:name}', static fn(string $name): string => "Hello, {$name}");

        $kernel = $this->createKernel($container, $router);
        $response = $kernel->handle($this->createRequest('/hello/World'));

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('text/html; charset=utf-8', $response->getHeaderLine('Content-Type'));
        self::assertSame('Hello, World', (string) $response->getBody());
    }

    public function testErrorHandlerBuildsErrorResponse(): void
    {
        $container = DIContainer::create();
        $router = $this->createRouter($container);
        $errorHandler = $this->createMock(ErrorHandlerInterface::class);
        $errorHandler->method('handle')->willReturn('not found');

        $kernel = $this->createKernel($container, $router, $errorHandler);
        $response = $kernel->handle($this->createRequest('/missing'));

        self::assertSame(404, $response->getStatusCode());
        self::assertSame('not found', (string) $response->getBody());
    }

    private function createRouter(DIContainer $container): Router
    {
        return new Router($container, new Validator($container));
    }

    private function createKernel(
        DIContainer $container,
        Router $router,
        ?ErrorHandlerInterface $errorHandler = null,
    ): HttpKernel {
        return new HttpKernel(
            new Response(new Stream('')),
            $router,
            $this->createMock(LoggerInterface::class),
            $errorHandler ?? $this->createMock(ErrorHandlerInterface::class),
            new EventDispatcher($container),
        );
    }

    private function createRequest(string $path): ServerRequestInterface
    {
        return new ServerRequest(
            uri: new Uri($path),
            body: new Stream(''),
            method: 'GET',
        );
    }
}
