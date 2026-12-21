<?php

declare(strict_types=1);

namespace Atlas\Http\Contract;

use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * Интерфейс HTTP-ядра приложения (Http Kernel).
 *
 * Является центральной точкой обработки входящих HTTP-запросов.
 * Принимает объект серверного запроса, пропускает его через цепочку обработки
 * (например, роутинг, контроллеры, middleware) и возвращает сформированный HTTP-ответ.
 */
interface HttpKernelInterface
{
    /**
     * Обрабатывает входящий HTTP-запрос и преобразует его в HTTP-ответ.
     *
     * @param ServerRequestInterface $request Объект входящего HTTP-запроса (PSR-7 / ServerRequest).
     * @return ResponseInterface Объект сформированного HTTP-ответа (PSR-7 / Response).
     * @throws \Throwable Если в процессе обработки запроса или работы контроллеров произошла критическая ошибка.
     */
    public function handle(ServerRequestInterface $request): ResponseInterface;
}
