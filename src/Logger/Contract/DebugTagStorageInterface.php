<?php

declare(strict_types=1);

namespace Atlas\Logger\Contract;

/**
 * Интерфейс хранилища отладочных тегов (Debug Tag Storage).
 *
 * Предоставляет механизм для сохранения и получения уникального идентификатора
 * (тега) текущего процесса или запроса. Используется для сквозного логирования (Correlation ID)
 * и профилирования, позволяя связывать логи и метрики в рамках одной сессии выполнения.
 */
interface DebugTagStorageInterface
{
    /**
     * Возвращает текущий отладочный тег.
     *
     * @return string Строка с уникальным тегом.
     */
    public function getTag(): string;

    /**
     * Устанавливает уникальный отладочный тег для текущего процесса.
     *
     * @param string $tag Уникальный идентификатор (например, UUID, хэш или Correlation ID).
     * @return void
     */
    public function setTag(string $tag): void;
}
