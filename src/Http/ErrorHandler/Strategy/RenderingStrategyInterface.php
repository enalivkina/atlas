<?php

declare(strict_types=1);

namespace Atlas\Http\ErrorHandler\Strategy;

use Throwable;

/**
 * Интерфейс стратегии рендеринга (Rendering Strategy).
 *
 * Определяет контракт для компонентов, отвечающих за визуализацию (рендеринг)
 * исключений и ошибок в текстовый или структурированный формат (HTML, JSON, XML, Plain Text).
 * Используется в механизмах логирования или глобальной обработки ошибок (Error Handler).
 */
interface RenderingStrategyInterface
{
    /**
     * Преобразует перехваченное исключение в строковое представление для вывода.
     *
     * @param \Throwable $throwable Объект перехваченного исключения или ошибки.
     * @return string Сформированный контент (например, готовая HTML-страница ошибки, JSON-строка или лог-сообщение).
     */
    public function execute(Throwable $throwable): string;
}
