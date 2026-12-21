<?php

declare(strict_types=1);

namespace Atlas\Resource\Query;

/**
 * Интерфейс строителя SQL-запросов (Query Builder).
 *
 * Предоставляет объектно-ориентированный программный интерфейс (Fluent API)
 * для динамического конструирования SQL-запросов (преимущественно SELECT).
 * Позволяет безопасно собирать тело запроса и подготавливать параметры для
 * последующей передачи в PDO или другой драйвер БД.
 */
interface QueryBuilderInterface
{
    /**
     * Задает список выбираемых полей или выражений для конструкции SELECT.
     *
     * @param array|string $fields Массив полей ['id', 'name'] или строка с перечислением '*'.
     * @return static Возвращает текущий экземпляр для цепочки вызовов.
     */
    public function select(array|string $fields): static;

    /**
     * Задает целевую таблицу или ресурс для конструкции FROM.
     *
     * @param array|string $resource Имя таблицы (строка) или массив для задания алиаса ['u' => 'users'].
     * @return static Возвращает текущий экземпляр для цепочки вызовов.
     */
    public function from(array|string $resource): static;

    /**
     * Добавляет базовые условия фильтрации для конструкции WHERE.
     *
     * @param array $condition Ассоциативный массив условий (например, ['status' => 'active', 'age' => 18]).
     * @return static Возвращает текущий экземпляр для цепочки вызовов.
     */
    public function where(array $condition): static;

    /**
     * Добавляет фильтрацию по списку значений для конструкции WHERE IN.
     *
     * @param string $column Имя проверяемой колонки.
     * @param array $values Массив разрешенных значений.
     * @return static Возвращает текущий экземпляр для цепочки вызовов.
     */
    public function whereIn(string $column, array $values): static;

    /**
     * Добавляет операцию соединения таблиц (JOIN).
     *
     * @param string $type Тип соединения (INNER, LEFT, RIGHT).
     * @param string|array $resource Имя присоединяемой таблицы или массив с алиасом.
     * @param string $on Условие соединения (например, 'orders.user_id = users.id').
     * @return static Возвращает текущий экземпляр для цепочки вызовов.
     */
    public function join(string $type, string|array $resource, string $on): static;

    /**
     * Задает сортировку результирующей выборки для конструкции ORDER BY.
     *
     * @param array $columns Массив колонок и направлений сортировки (например, ['created_at' => 'DESC', 'id' => 'ASC']).
     * @return static Возвращает текущий экземпляр для цепочки вызовов.
     */
    public function orderBy(array $columns): static;

    /**
     * Ограничивает количество возвращаемых строк (LIMIT).
     *
     * @param int $limit Максимальное количество строк.
     * @return static Возвращает текущий экземпляр для цепочки вызовов.
     */
    public function limit(int $limit): static;

    /**
     * Задает смещение для начала выборки строк (OFFSET).
     *
     * Используется совместно с limit() для организации постраничной навигации (пагинации).
     *
     * @param int $offset Количество пропускаемых строк.
     * @return static Возвращает текущий экземпляр для цепочки вызовов.
     */
    public function offset(int $offset): static;

    /**
     * Компилирует собранный запрос и возвращает объект с подготовленным SQL-стейтментом и плейсхолдерами.
     *
     * Результат этого метода передается напрямую в `DataBaseConnectionInterface` для выполнения.
     *
     * @return StatementParameterInterface Объект, инкапсулирующий SQL-строку и массив параметров для bound-биндинга.
     */
    public function getStatement(): StatementParameterInterface;

    /**
     * Сбрасывает состояние строителя запросов до начального (очищает все ранее вызванные конструкции).
     *
     * Позволяет повторно использовать один и тот же экземпляр класса для сборки нового SQL-запроса.
     *
     * @return static Возвращает текущий экземпляр для цепочки вызовов.
     */
    public function reset(): static;
}
