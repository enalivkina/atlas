<?php

declare(strict_types=1);

namespace Atlas\EventDispatcher\Contract;

use Atlas\EventDispatcher\Message;

/**
 * Интерфейс наблюдателя (Observer).
 *
 * Описывает компонент, который ожидает уведомлений от диспетчера событий
 * и реагирует на них при их наступлении.
 */
interface ObserverInterface
{
    /**
     * Обрабатывает поступившее событие.
     *
     * Вызывается диспетчером событий (Event Dispatcher) при наступлении
     * события, на которое подписан данный наблюдатель.
     *
     * @param Message $event Объект сообщения или контекст данных, описывающий событие.
     * @return void
     */
    public function observe(Message $event): void;
}
