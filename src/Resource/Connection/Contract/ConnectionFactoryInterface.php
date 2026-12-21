<?php

declare(strict_types=1);

namespace Atlas\Resource\Connection\Contract;

/**
 * Интерфейс фабрики подключений к базе данных (Connection Factory).
 *
 * Определяет контракт для создания и настройки объектов соединений с базой данных
 * на основе переданных конфигурационных параметров. Абстрагирует процесс инициализации
 * драйверов (например, PDO, MySQLi или специфичных NoSQL клиентов).
 */
interface ConnectionFactoryInterface
{
    /**
     * Создает и инициализирует новый экземпляр подключения к базе данных.
     *
     * @param array $config Ассоциативный массив параметров конфигурации (хост, порт, имя БД, пользователь, пароль, опции драйвера).
     * @return DataBaseConnectionInterface Экземпляр настроенного подключения к базе данных.
     * @throws \InvalidArgumentException Если в конфигурации отсутствуют обязательные параметры.
     * @throws \RuntimeException Если не удалось установить соединение с сервером баз данных.
     */
    public function createConnection(array $config): DataBaseConnectionInterface;
}
