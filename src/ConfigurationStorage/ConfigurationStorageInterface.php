<?php

namespace Atlas\ConfigurationStorage;

/**
 * Определяет контракт хранилища конфигурации приложения.
 *
 * Предоставляет доступ к значениям конфигурации по ключу.
 */
interface ConfigurationStorageInterface
{
    /**
     * Возвращает значение конфигурации по указанному ключу.
     *
     * @param string $key Ключ конфигурационного параметра.
     *
     * @return mixed Значение конфигурационного параметра.
     */
    public function get(string $key): mixed;
}
