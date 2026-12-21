<?php

declare(strict_types=1);

namespace Atlas\Http\Router\Contract;

use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * Интерфейс посредника (Middleware).
 *
 * Определяет контракт для компонентов цепочки обработки (pipeline) HTTP-запроса.
 * Посредник может инспектировать и изменять входящий запрос, а затем передать
 * управление следующему обработчику через $next. Для прерывания обработки
 * используется HttpException.
 */
interface MiddlewareInterface
{
    /**
     * @param  RequestInterface $request
     * @param  ResponseInterface $response
     * @param  callable $next
     * @return void
     */
    public function __invoke(RequestInterface $request, ResponseInterface $response, callable $next): void;
}
