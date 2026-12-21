<?php

declare(strict_types=1);

namespace Atlas\tests\Unit\Http;

use Atlas\Common\Contract\ErrorHandlerInterface;
use Atlas\EventDispatcher\Contract\EventDispatcherInterface;
use Atlas\Http\Exceptions\HttpException;
use Atlas\Http\Exceptions\HttpNotFoundException;
use Atlas\Http\Exceptions\HttpNotAcceptableException;
use Atlas\Http\HttpKernel;
use Atlas\Http\Response;
use Atlas\Http\Router\Contract\HttpRouterInterface;
use Atlas\Http\Stream;
use Atlas\Logger\Contract\LoggerInterface;
use Codeception\PHPUnit\TestCase;
use PHPUnit\Framework\MockObject\MockObject;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class HttpKernelTest extends TestCase
{
    private Response $response;
    private HttpRouterInterface&MockObject $router;
    private LoggerInterface&MockObject $logger;
    private ErrorHandlerInterface&MockObject $errorHandler;
    private EventDispatcherInterface&MockObject $eventDispatcher;

    protected function setUp(): void
    {
        $this->response = new Response(new Stream(''));
        $this->router = $this->createMock(HttpRouterInterface::class);
        $this->logger = $this->createMock(LoggerInterface::class);
        $this->errorHandler = $this->createMock(ErrorHandlerInterface::class);
        $this->eventDispatcher = $this->createMock(EventDispatcherInterface::class);
    }

    public function testReturnsHtmlResponse(): void
    {
        $request = $this->createRequest(['text/html']);
        $this->router->expects(self::once())
            ->method('dispatch')
            ->with($request, self::isInstanceOf(ResponseInterface::class))
            ->willReturn('Hello');

        $response = $this->createKernel()->handle($request);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('text/html; charset=utf-8', $response->getHeaderLine('Content-Type'));
        self::assertSame('Hello', (string) $response->getBody());
    }

    public function testPreservesCustomResponseStatusHeadersAndBody(): void
    {
        $request = $this->createRequest(['application/json']);
        $custom = new Response(
            new Stream('created'),
            [
                'Content-Type' => 'application/json',
                'Location' => '/users/1',
                'X-Custom' => ['one', 'two'],
            ],
            statusCode: 201,
        );
        $this->router->method('dispatch')->willReturn($custom);

        $response = $this->createKernel()->handle($request);

        self::assertSame($custom, $response);
        self::assertSame(201, $response->getStatusCode());
        self::assertSame('application/json', $response->getHeaderLine('Content-Type'));
        self::assertSame('/users/1', $response->getHeaderLine('Location'));
        self::assertSame(['one', 'two'], $response->getHeader('X-Custom'));
        self::assertSame('created', (string) $response->getBody());
    }

    public function testArrayResultBecomesJsonResponse(): void
    {
        $request = $this->createRequest(['application/json']);
        $this->router->method('dispatch')->willReturn(['message' => 'ok']);

        $response = $this->createKernel()->handle($request);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('application/json; charset=utf-8', $response->getHeaderLine('Content-Type'));
        self::assertSame(['message' => 'ok'], json_decode((string) $response->getBody(), true));
    }

    public function testUsesFreshResponseBodyForEveryRequest(): void
    {
        $this->response = new Response(new Stream('stale'));
        $this->router->method('dispatch')->willReturn('first', 'second');
        $kernel = $this->createKernel();
        $request = $this->createRequest([]);

        $firstResponse = $kernel->handle($request);
        $secondResponse = $kernel->handle($request);

        self::assertSame('first', (string) $firstResponse->getBody());
        self::assertSame('second', (string) $secondResponse->getBody());
        self::assertNotSame($firstResponse, $secondResponse);
    }

    public function testRejectsUnacceptableResponseContentType(): void
    {
        $request = $this->createRequest(['application/xml']);
        $this->router->method('dispatch')->willReturn('Hello');
        $this->errorHandler->expects(self::once())
            ->method('handle')
            ->with(self::isInstanceOf(HttpNotAcceptableException::class))
            ->willReturn('406');

        $response = $this->createKernel()->handle($request);

        self::assertSame(406, $response->getStatusCode());
        self::assertSame('406', (string) $response->getBody());
    }

    public function testRejectsContentTypeWithZeroQuality(): void
    {
        $request = $this->createRequest(['application/json;q=0, text/html;q=0.5']);
        $this->router->method('dispatch')->willReturn(['message' => 'ok']);
        $this->errorHandler->method('handle')->willReturn('406');

        $response = $this->createKernel()->handle($request);

        self::assertSame(406, $response->getStatusCode());
    }

    public function testAcceptsContentTypeWithPositiveQuality(): void
    {
        $request = $this->createRequest(['application/json;q=0.5, text/html;q=0.9']);
        $this->router->method('dispatch')->willReturn(['message' => 'ok']);

        $response = $this->createKernel()->handle($request);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('application/json; charset=utf-8', $response->getHeaderLine('Content-Type'));
    }

    public function testHttpExceptionKeepsStatusAndRendersHtmlError(): void
    {
        $request = $this->createRequest([]);
        $exception = new HttpNotFoundException('missing');
        $this->router->method('dispatch')->willThrowException($exception);
        $this->errorHandler->expects(self::once())
            ->method('setMode')
            ->with('html');
        $this->errorHandler->expects(self::once())
            ->method('handle')
            ->with($exception)
            ->willReturn('404 page');

        $response = $this->createKernel()->handle($request);

        self::assertSame(404, $response->getStatusCode());
        self::assertSame('Not Found', $response->getReasonPhrase());
        self::assertSame('text/html; charset=utf-8', $response->getHeaderLine('Content-Type'));
        self::assertSame('404 page', (string) $response->getBody());
    }

    public function testThrowableProducesInternalServerErrorWithoutMessageLeak(): void
    {
        $request = $this->createRequest([]);
        $exception = new \RuntimeException('secret detail');
        $this->router->method('dispatch')->willThrowException($exception);
        $this->logger->expects(self::once())
            ->method('error')
            ->with('secret detail');
        $this->errorHandler->method('handle')->willReturn('error page');

        $response = $this->createKernel()->handle($request);

        self::assertSame(500, $response->getStatusCode());
        self::assertSame('Internal Server Error', $response->getReasonPhrase());
        self::assertStringNotContainsString('secret detail', $response->getReasonPhrase());
        self::assertSame('error page', (string) $response->getBody());
    }

    public function testJsonErrorModeFollowsAcceptHeader(): void
    {
        $request = $this->createRequest(['application/json']);
        $exception = new HttpException(404, 'missing');
        $this->router->method('dispatch')->willThrowException($exception);
        $this->errorHandler->expects(self::once())
            ->method('setMode')
            ->with('json');
        $this->errorHandler->method('handle')->willReturn('{"message":"missing"}');

        $response = $this->createKernel()->handle($request);

        self::assertSame(404, $response->getStatusCode());
        self::assertSame('application/json; charset=utf-8', $response->getHeaderLine('Content-Type'));
        self::assertSame('{"message":"missing"}', (string) $response->getBody());
    }

    private function createKernel(): HttpKernel
    {
        return new HttpKernel(
            response: $this->response,
            router: $this->router,
            logger: $this->logger,
            errorHandler: $this->errorHandler,
            eventDispatcher: $this->eventDispatcher,
        );
    }

    private function createRequest(array $acceptHeaders): ServerRequestInterface
    {
        $request = $this->createMock(ServerRequestInterface::class);
        $request->method('getHeader')->with('Accept')->willReturn($acceptHeaders);

        return $request;
    }
}
