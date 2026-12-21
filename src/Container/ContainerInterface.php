<?php

declare(strict_types=1);

namespace Atlas\Container;

use Psr\Container\ContainerInterface as PsrContainerInterface;

/**
 * Интерфейс DI-контейнера.
 *
 * Обеспечивает фабричные методы для создания контейнера, динамическую сборку объектов,
 * вызов методов с автоматическим внедрением зависимостей, а также регистрацию синглтонов.
 * Расширяет стандартный PSR-11 ContainerInterface.
 */
interface ContainerInterface extends PsrContainerInterface
{
    /**
     * Создает и инициализирует экземпляр контейнера с переданной конфигурацией.
     *
     * @param array $config Массив настроек и конфигурации для инициализации контейнера.
     * @return self Возвращает новый экземпляр контейнера.
     */
    public static function create(array $config = []): self;

    /**
     * Создание экземпляра объекта в зависимости от имени класса
     *
     * @param string $dependencyName имя зависимости, для которой нужно создать объект
     * @param array $args предподготовленные параметры конструктора
     * @return object возвращает экземпляр объекта в зависимости от имени класса
     */
    public function build(string $dependencyName, array $args = []): object;

    /**
     * Выполняет вызов указанного обработчика (callable или объекта)
     * с внедрением зависимостей в качестве параметров метода или аргументов функции
     *
     * @param object|string $handler обработчик
     * @param string $method имя метода
     * @param array $args предподготовленные параметры конструктора
     * @return mixed Результат выполнения обработчика
     */
    public function call(object|string $handler, string $method, array $args = []): mixed;

    /**
     * Регистрирует зависимость как синглтон.
     *
     * @param string $id Идентификатор зависимости.
     * @param string|callable $dependency Класс зависимости или callable-фабрика.
     * @param array $args Параметры конструктора, которые будут использованы при первом создании объекта.
     * @return void
     */
    public function registerSingleton(string $id, string|callable $dependency, array $args = []): void;

    /**
     * Возвращает экземпляр объекта по его уникальному идентификатору из контейнера.
     *
     * @param string $id Уникальный идентификатор зависимости (имя интерфейса или класса).
     * @throws \Psr\Container\ContainerExceptionInterface Если не удалось разрешить зависимость.
     * @throws \Psr\Container\NotFoundExceptionInterface Если зависимость не найдена в контейнере.
     * @return object Экземпляр запрашиваемого объекта.
     */
    public function get(string $id): object;

    /**
     * Проверяет, зарегистрирован ли объект или сервис с указанным идентификатором в контейнере.
     *
     * @param string $id Уникальный идентификатор зависимости.
     * @return bool True, если зависимость найдена, иначе false.
     */
    public function has(string $id): bool;
}
