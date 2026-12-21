<?php

declare(strict_types=1);

namespace Atlas\EventDispatcher\Contract;

use Atlas\EventDispatcher\Message;

/**
 * Интерфейс диспетчера событий (Event Dispatcher).
 *
 * Реализует паттерн Observer (Наблюдатель) для обеспечения слабого связывания
 * между компонентами приложения через генерацию и обработку событий.
 */
interface EventDispatcherInterface
{
    /**
     * Настраивает подписки на события.
     *
     * @param array $config Конфигурация [имя события => классы наблюдателей].
     * @return void
     */
    public function configure(array $config): void;

    /**
     * Подписывает наблюдателя к определенному событию.
     *
     * @param string $eventName Имя события.
     * @param string $observer Класс наблюдателя.
     * @return void
     */
    public function attach(string $eventName, string $observer): void;

    /**
     * Отписывает наблюдателя от определенного события.
     *
     * @param string $eventName Имя события.
     * @param string $observer Класс наблюдателя.
     * @return void
     */
    public function detach(string $eventName, string $observer): void;

    /**
     * Запускает событие и уведомляет соответствующего наблюдателя с переданным сообщением
     *
     * @param string $eventName Имя события.
     * @param Message $message Сообщение, передаваемое наблюдателю.
     * @return void
     */
    public function trigger(string $eventName, Message $message): void;
}
