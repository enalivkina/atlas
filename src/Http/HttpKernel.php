<?php

declare(strict_types=1);

namespace Atlas\Http;

use Atlas\Common\Contract\ErrorHandlerInterface;
use Atlas\EventDispatcher\Contract\EventDispatcherInterface;
use Atlas\Http\Contract\HttpKernelInterface;
use Atlas\Http\Contract\ServerResponseInterface;
use Atlas\Http\Enum\ContentType;
use Atlas\Http\Enum\KernelEvent;
use Atlas\Http\Enum\StatusCode;
use Atlas\Http\Exceptions\HttpException;
use Atlas\Http\Exceptions\HttpNotAcceptableException;
use Atlas\Http\Observer\KernelRequestObserver;
use Atlas\Http\Router\Contract\HttpRouterInterface;
use Atlas\Logger\Contract\LoggerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class HttpKernel implements HttpKernelInterface
{
    public function __construct(
        private readonly ServerResponseInterface $response,
        private readonly HttpRouterInterface $router,
        private readonly LoggerInterface $logger,
        private readonly ErrorHandlerInterface $errorHandler,
        private readonly EventDispatcherInterface $eventDispatcher,
    ) {}

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $response = $this->createFreshResponse();

        try {
            $result = $this->router->dispatch($request, $response);

            return $this->createResultResponse($result, $request, $response);
        } catch (HttpException $exception) {
            $this->logger->error($exception->getMessage());

            return $this->createErrorResponse(
                $request,
                $response,
                $exception,
                $exception->getStatusCode(),
            );
        } catch (\Throwable $exception) {
            $this->logger->error($exception->getMessage());

            $this->eventDispatcher->attach(KernelEvent::REQUEST->value, KernelRequestObserver::class);

            return $this->createErrorResponse(
                $request,
                $response,
                $exception,
                StatusCode::STATUS_INTERNAL_SERVER_ERROR->value,
            );
        }
    }

    private function createFreshResponse(): ResponseInterface
    {
        return $this->response->withBody(new Stream(''));
    }

    private function createResultResponse(
        mixed $result,
        ServerRequestInterface $request,
        ResponseInterface $response,
    ): ResponseInterface {
        if ($result instanceof ResponseInterface === true) {
            $contentType = $result->getHeaderLine('Content-Type');

            if ($contentType === '') {
                $contentType = 'text/html';
            }

            if ($this->isContentTypeAccepted($contentType, $request->getHeader('Accept')) === false) {
                throw new HttpNotAcceptableException();
            }

            return $result;
        }

        if (is_array($result) === true) {
            $body = json_encode(
                $result,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
            );

            return $this->writeResponse(
                $response,
                $request,
                $body,
                'application/json; charset=utf-8',
            );
        }

        return $this->writeResponse(
            $response,
            $request,
            (string) $result,
            'text/html; charset=utf-8',
        );
    }

    private function writeResponse(
        ResponseInterface $response,
        ServerRequestInterface $request,
        string $body,
        string $contentType,
    ): ResponseInterface {
        if ($this->isContentTypeAccepted($contentType, $request->getHeader('Accept')) === false) {
            throw new HttpNotAcceptableException();
        }

        $response = $response
            ->withStatus(StatusCode::STATUS_OK->value)
            ->withHeader('Content-Type', $contentType);
        $response->getBody()->write($body);

        return $response;
    }

    private function createErrorResponse(
        ServerRequestInterface $request,
        ResponseInterface $response,
        \Throwable $throwable,
        int $statusCode,
    ): ResponseInterface {
        $mode = ContentType::HTML->value;
        $contentType = 'text/html; charset=utf-8';

        if ($this->prefersJson($request->getHeader('Accept')) === true) {
            $mode = ContentType::JSON->value;
            $contentType = 'application/json; charset=utf-8';
        }

        $this->errorHandler->setMode($mode);
        $body = $this->errorHandler->handle($throwable);
        $response = $response
            ->withStatus($statusCode)
            ->withHeader('Content-Type', $contentType);
        $response->getBody()->write($body);

        return $response;
    }

    private function isContentTypeAccepted(string $contentType, array $acceptHeaders): bool
    {
        return $this->getContentTypeQuality($contentType, $acceptHeaders) > 0.0;
    }

    private function prefersJson(array $acceptHeaders): bool
    {
        $jsonQuality = $this->getContentTypeQuality('application/json', $acceptHeaders);

        if ($jsonQuality <= 0.0) {
            return false;
        }

        $htmlQuality = $this->getContentTypeQuality('text/html', $acceptHeaders);

        return $jsonQuality > $htmlQuality;
    }

    private function getContentTypeQuality(string $contentType, array $acceptHeaders): float
    {
        if (empty($acceptHeaders) === true) {
            return 1.0;
        }

        $target = strtolower(trim(explode(';', $contentType)[0]));
        $items = explode(',', implode(',', $acceptHeaders));
        $bestSpecificity = -1;
        $bestQuality = 0.0;

        foreach ($items as $item) {
            $parts = explode(';', $item);
            $range = strtolower(trim((string) array_shift($parts)));

            if ($range === '') {
                continue;
            }

            $specificity = $this->getMediaRangeSpecificity($range, $target);

            if ($specificity < 0) {
                continue;
            }

            $quality = $this->getMediaRangeQuality($parts);

            if ($specificity < $bestSpecificity) {
                continue;
            }

            if ($specificity > $bestSpecificity) {
                $bestSpecificity = $specificity;
                $bestQuality = $quality;

                continue;
            }

            if ($quality > $bestQuality) {
                $bestQuality = $quality;
            }
        }

        return $bestQuality;
    }

    private function getMediaRangeSpecificity(string $mediaRange, string $contentType): int
    {
        if ($mediaRange === '*/*') {
            return 0;
        }

        $rangeParts = explode('/', $mediaRange, 2);
        $targetParts = explode('/', $contentType, 2);

        if (count($rangeParts) !== 2) {
            return -1;
        }

        if (count($targetParts) !== 2) {
            return -1;
        }

        if ($rangeParts[0] !== $targetParts[0]) {
            return -1;
        }

        if ($rangeParts[1] === '*') {
            return 1;
        }

        if ($mediaRange === $contentType) {
            return 2;
        }

        return -1;
    }

    private function getMediaRangeQuality(array $parts): float
    {
        foreach ($parts as $part) {
            $pair = explode('=', $part, 2);

            if (count($pair) !== 2) {
                continue;
            }

            if (strtolower(trim($pair[0])) !== 'q') {
                continue;
            }

            return (float) trim($pair[1]);
        }

        return 1.0;
    }
}
