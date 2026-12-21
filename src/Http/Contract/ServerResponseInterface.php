<?php

declare(strict_types=1);

namespace Atlas\Http\Contract;

use Psr\Http\Message\ResponseInterface;

/**
 * Интерфейс ответа сервера (Server Response).
 *
 * Расширяет стандартный HTTP-ответ PSR-7, добавляя метод для
 * непосредственной отправки заголовков и тела ответа клиенту (браузеру).
 */
interface ServerResponseInterface extends ResponseInterface
{
    /**
     * Отправляет HTTP-ответ клиенту.
     *
     * Выводит все HTTP-заголовки (включая код состояния) с помощью функции header()
     * и отправляет тело ответа в поток вывода (output stream).
     *
     * @return void
     */
    public function send(): void;
}
