<?php

declare(strict_types=1);

namespace Atlas\Resource\Contract;

/**
 * Интерфейс фильтрации данных ресурсов (Resource Data Filter).
 *
 * Предоставляет гибкий Fluent API для конфигурации ограничений (доступных полей,
 * фильтров и связей) и последующей выборки/фильтрации данных конкретного ресурса.
 * Часто применяется при реализации динамических API (например, JSON:API или REST-фильтров).
 */
interface ResourceDataFilterInterface
{
    /**
     * Устанавливает имя целевого ресурса (например, имя таблицы или сущности).
     *
     * @param string $name Имя ресурса.
     * @return static Возвращает текущий экземпляр для цепочки вызовов.
     */
    public function setResourceName(string $name): static;

    /**
     * Устанавливает белый список полей, которые разрешено запрашивать и возвращать.
     *
     * @param string[] $fieldNames Массив названий доступных полей.
     * @return static Возвращает текущий экземпляр для цепочки вызовов.
     */
    public function setAccessibleFields(array $fieldNames): static;

    /**
     * Устанавливает белый список полей и операторов, по которым разрешена фильтрация.
     *
     * @param string[] $filterNames Массив названий разрешенных фильтров.
     * @return static Возвращает текущий экземпляр для цепочки вызовов.
     */
    public function setAccessibleFilters(array $filterNames): static;

    /**
     * Конфигурирует список связанных сущностей (отношений), которые могут быть загружены с ресурсом.
     *
     * @param array $relationships Массив конфигурации связей.
     * @return static Возвращает текущий экземпляр для цепочки вызовов.
     */
    public function setRelationships(array $relationships): static;

    /**
     * Возврат коллекции ресурсов, отфильтрованных в соответствии с условиями
     *
     * @param array $condition
     * Пример:
     * [
     *     "fields" => [
     *         "id",
     *         "order_id",
     *         "name",
     *     ],
     *     "filter" => [
     *         "order_id" => [
     *             "$eq" => 3,
     *         ],
     *     ],
     * ]
     * @return array
     * Пример:
     * [
     *     [
     *         "id" => 1,
     *         "order_id" => 3,
     *         "name" => "Некоторое имя 1"
     *     ],
     *     [
     *         "id" => 2,
     *         "order_id" => 3,
     *         "name" => "Некоторое имя 2"
     *     ],
     * ]
     */
    public function filterAll(array $condition): array;

    /**
     * Возврат ресурса, отфильтрованного в соответствии с условиями
     *
     * @param array $condition
     * Пример:
     * [
     *     "fields" => [
     *         "id",
     *         "name",
     *     ],
     *     "filter" => [
     *         "id" => [
     *             "$eq" => 1,
     *         ],
     *     ],
     * ]
     * @return array|null
     * Пример:
     * [
     *     "id" => 1,
     *     "name" => "Некоторое имя 1"
     * ],
     */
    public function filterOne(array $condition): array|null;
}
