<?php

declare(strict_types=1);

namespace Atlas\tests\Support\Http\Route;

use Atlas\Http\Router\Contract\MiddlewareInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

final class AuthMiddleware implements MiddlewareInterface
{
    public function __invoke(RequestInterface $request, ResponseInterface $response, callable $next): void
    {
        $next($request, $response);
    }
}
