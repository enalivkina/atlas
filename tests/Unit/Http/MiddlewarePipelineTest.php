<?php

declare(strict_types=1);

namespace Atlas\tests\Unit\Http;

use Atlas\Container\DIContainer;
use Atlas\Http\Contract\ServerResponseInterface;
use Atlas\Http\Exceptions\HttpUnauthorizedException;
use Atlas\Http\Response;
use Atlas\Http\Router\Router;
use Atlas\Http\ServerRequest;
use Atlas\Http\Stream;
use Atlas\Http\Uri;
use Atlas\tests\Support\Container\ResetsContainerSingleton;
use Atlas\tests\Support\Http\Route\RequestController;
use Atlas\Validator\Validator;
use Codeception\PHPUnit\TestCase;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class MiddlewarePipelineTest extends TestCase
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

    public function testMiddlewareCanAbortRequestWithHttpException(): void
    {
        $container = DIContainer::create();
        $router = $this->createRouter($container);
        $controllerCalled = false;

        $router->addMiddleware(
            function (
                RequestInterface $request,
                ResponseInterface $response,
                callable $next,
            ): void {
                throw new HttpUnauthorizedException('denied');
            },
        );
        $router->get('/protected', function () use (&$controllerCalled): string {
            $controllerCalled = true;

            return 'controller';
        });

        try {
            $router->dispatch($this->createRequest('/protected'), $this->createResponse());
            self::fail('Ожидалось HttpUnauthorizedException');
        } catch (HttpUnauthorizedException $exception) {
            self::assertSame(401, $exception->getStatusCode());
            self::assertSame('denied', $exception->getMessage());
        }

        self::assertFalse($controllerCalled);
    }

    public function testMiddlewareCanModifyRequestAndReturnControllerResult(): void
    {
        $container = DIContainer::create();
        $router = $this->createRouter($container);
        $order = [];

        $router->addMiddleware(
            function (
                RequestInterface $request,
                ResponseInterface $response,
                callable $next,
            ) use (&$order): void {
                $order[] = 'before';
                $next($request->withHeader('X-Middleware', 'passed'), $response);
                $order[] = 'after';
            },
        );
        $router->get(
            '/greet/{:name}',
            function (ServerRequestInterface $request, string $name) use (&$order): string {
                $order[] = 'controller';

                return $request->getHeaderLine('X-Middleware') . ':' . $name;
            },
        );

        $result = $router->dispatch($this->createRequest('/greet/World'), $this->createResponse());

        self::assertSame('passed:World', $result);
        self::assertSame(['before', 'controller', 'after'], $order);
    }

    public function testGlobalMiddlewareIsInvokedOnce(): void
    {
        $container = DIContainer::create();
        $router = $this->createRouter($container);
        $calls = 0;

        $router->addMiddleware(
            function (
                RequestInterface $request,
                ResponseInterface $response,
                callable $next,
            ) use (&$calls): void {
                $calls++;

                $next($request, $response);
            },
        );
        $router->get('/users', function (): string {
            return 'users';
        });

        self::assertSame(
            'users',
            $router->dispatch($this->createRequest('/users'), $this->createResponse()),
        );
        self::assertSame(1, $calls);
    }

    public function testPassesRequestExplicitlyToControllerConstructor(): void
    {
        $container = DIContainer::create();
        $router = $this->createRouter($container);
        $router->get('/explicit', RequestController::class . '::index');
        $request = new ServerRequest(
            uri: new Uri('/explicit'),
            body: new Stream(''),
            headers: ['X-Request' => 'explicit'],
            method: 'GET',
        );

        $result = $router->dispatch($request, $this->createResponse());

        self::assertSame('explicit', $result);
    }

    public function testDispatchDoesNotRegisterRequestOrResponseInContainer(): void
    {
        $container = DIContainer::create();
        $router = $this->createRouter($container);
        $router->get('/users', static fn(): string => 'users');

        $router->dispatch($this->createRequest('/users'), $this->createResponse());

        self::assertFalse($container->has(ServerRequestInterface::class));
        self::assertFalse($container->has(ServerResponseInterface::class));
    }

    public function testOptionalRouteParameterUsesDefaultValueDuringDispatch(): void
    {
        $container = DIContainer::create();
        $router = $this->createRouter($container);
        $router->get(
            '/users/{?:page|int=1}',
            static fn(int $page): string => "page:{$page}",
        );

        $withoutParameter = $router->dispatch(
            $this->createRequest('/users'),
            $this->createResponse(),
        );
        $withParameter = $router->dispatch(
            $this->createRequest('/users/5'),
            $this->createResponse(),
        );

        self::assertSame('page:1', $withoutParameter);
        self::assertSame('page:5', $withParameter);
    }

    private function createRouter(DIContainer $container): Router
    {
        return new Router($container, new Validator($container));
    }

    private function createResponse(): ResponseInterface
    {
        return new Response(new Stream(''));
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
