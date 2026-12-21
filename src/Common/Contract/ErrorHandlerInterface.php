<?php

declare(strict_types=1);

namespace Atlas\Common\Contract;

use Throwable;

/**
 * Обработчик ошибок приложения.
 *
 * Определяет единый контракт для обработки исключений и других объектов,
 * реализующих Throwable. Режим обработки позволяет изменять формат
 * результата в зависимости от контекста использования.
 */
interface ErrorHandlerInterface
{
    /**
     * Обрабатывает ошибку и формирует её строковое представление.
     *
     * @param Throwable $throwable Объект ошибки или исключения для обработки.
     *
     * @return string Результат обработки ошибки.
     */
    public function handle(Throwable $throwable): string;

    /**
     * Устанавливает режим обработки ошибок.
     *
     * Режим определяет способ или формат формирования результата
     * при обработке ошибки.
     *
     * @param string $mode Режим обработки ошибок.
     *
     * @return void
     */
    public function setMode(string $mode): void;
}
