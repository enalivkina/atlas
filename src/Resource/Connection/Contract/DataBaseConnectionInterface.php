<?php

declare(strict_types=1);

namespace Atlas\Resource\Connection\Contract;

use Atlas\Resource\Query\QueryBuilderInterface;

/**
 * Интерфейс подключения к базе данных (Database Connection).
 *
 * Определяет высокоуровневый контракт для выполнения безопасных операций
 * чтения (выборки) и записи (изменения данных) в хранилище. Работает в связке
 * со строителем запросов (Query Builder) для предотвращения SQL-инъекций.
 */
interface DataBaseConnectionInterface
{
    /**
     * Выполняет SQL-запрос и возвращает массив всех найденных строк.
     *
     * @param QueryBuilderInterface $query Объект строителя запросов с предкомпилированным SQL и параметрами.
     * @return array[] Массив ассоциативных массивов, где каждый элемент — строка из БД.
     */
    public function select(QueryBuilderInterface $query): array;

    /**
     * Выполняет SQL-запрос и возвращает только одну (первую) строку.
     *
     * @param QueryBuilderInterface $query Объект строителя запросов.
     * @return array|null Ассоциативный массив строки или null, если по запросу ничего не найдено.
     */
    public function selectOne(QueryBuilderInterface $query): null|array;

    /**
     * Выполняет SQL-запрос и возвращает одномерный массив значений из одной колонки.
     *
     * Обычно используется, когда в SELECT запрашивается только одно поле для множества строк.
     *
     * @param QueryBuilderInterface $query Объект строителя запросов.
     * @return array Список значений выбранного столбца.
     */
    public function selectColumn(QueryBuilderInterface $query): array;

    /**
     * Выполняет SQL-запрос и возвращает единственное скалярное значение.
     *
     * Удобно для агрегатных функций, таких как COUNT(), SUM(), MAX() или получения конкретной ячейки.
     *
     * @param QueryBuilderInterface $query Объект строителя запросов.
     * @return mixed Скалярное значение (string, int, float, bool) или false/null при отсутствии результата.
     */
    public function selectScalar(QueryBuilderInterface $query): mixed;

    /**
     * Выполняет операцию обновления (UPDATE) существующих записей в таблице.
     *
     * @param string $resource Имя таблицы (ресурса) в базе данных.
     * @param array $data Ассоциативный массив обновляемых полей и их новых значений [поле => значение].
     * @param array $condition Ассоциативный массив условий для конструкции WHERE [поле => значение].
     * @return int Количество строк, затронутых обновлением.
     */
    public function update(string $resource, array $data, array $condition): int;

    /**
     * Выполняет операцию добавления (INSERT) новой записи в таблицу.
     *
     * @param string $resource Имя таблицы (ресурса) в базе данных.
     * @param array $data Ассоциативный массив вставляемых данных [поле => значение].
     * @return int Количество добавленных строк (обычно 1).
     */
    public function insert(string $resource, array $data): int;

    /**
     * Выполняет операцию удаления (DELETE) записей из таблицы по условию.
     *
     * @param string $resource Имя таблицы (ресурса) в базе данных.
     * @param array $condition Ассоциативный массив условий для конструкции WHERE [поле => значение].
     * @return int Количество удаленных строк.
     */
    public function delete(string $resource, array $condition): int;

    /**
     * Возвращает ID последней вставленной записи (или значение последовательности).
     *
     * @return string Идентификатор последней строки в виде строки.
     */
    public function getLastInsertId(): string;
}
