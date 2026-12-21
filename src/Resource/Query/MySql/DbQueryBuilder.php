<?php

declare(strict_types=1);

namespace Atlas\Resource\Query\MySql;

use Atlas\Resource\Query\Operator;
use Atlas\Resource\Query\QueryBuilderInterface;
use Atlas\Resource\Query\StatementParameterInterface;
use InvalidArgumentException;

final class DbQueryBuilder implements QueryBuilderInterface
{
    private ?string $select = null;
    private ?string $from = null;
    private ?string $where = null;
    private array $joins = [];
    private ?string $orderBy = null;
    private ?string $limit = null;
    private ?string $offset = null;
    private array $bindings = [];
    private string $tmpResourceName = '$$$TMP_RESOURCE_NAME$$$';
    private ?string $originalResourceName = null;

    public function reset(): static
    {
        $this->select = null;
        $this->from = null;
        $this->where = null;
        $this->joins = [];
        $this->orderBy = null;
        $this->limit = null;
        $this->offset = null;
        $this->bindings = [];
        $this->originalResourceName = null;

        return $this;
    }

    public function select(array|string $fields): static
    {
        if (is_string($fields) === true) {
            $fields = [$fields];
        }

        $fields = $this->buildFields($fields);

        $escapedFields = array_map(function (string $field): string {
            if (stripos($field, ' AS ') !== false) {
                [$original, $alias] = explode(' AS ', $field, 2);
                return $this->escapeField(trim($original)) . ' AS ' . $this->escapeField(trim($alias), true);
            }

            return $this->escapeField($field);
        }, $fields);

        $this->select = 'SELECT ' . implode(', ', $escapedFields);

        return $this;
    }

    public function from(array|string $resource): static
    {
        if (is_string($resource) === true) {
            $escapedResource = $this->escapeField($resource);
            $this->from = 'FROM ' . $escapedResource;
            $this->originalResourceName = $escapedResource;

            return $this;
        }

        if (count($resource) !== 1) {
            throw new InvalidArgumentException("FROM с массивом должен содержать [alias => table]");
        }

        $alias = array_key_first($resource);
        $table = $this->escapeField($resource[$alias]);
        $alias = $this->escapeField($alias);

        $this->from = "FROM $table AS $alias";
        $this->originalResourceName = $alias;

        return $this;
    }

    public function where(array $condition): static
    {
        $conditions = $this->buildFilterConditions($condition);

        if (empty($conditions) === true) {
            return $this;
        }

        if ($this->where === null) {
            $this->where = 'WHERE ' . implode(' AND ', $conditions);

            return $this;
        }

        $this->where .= ' AND ' . implode(' AND ', $conditions);

        return $this;
    }

    private function buildFilterConditions(array $filters): array
    {
        $conditions = [];

        foreach ($filters as $field => $operators) {
            $field = $this->escapeField($this->buildFilterFieldName($field));

            if (is_array($operators) === false) {
                $operators = [Operator::EQ->value => $operators];
            }

            foreach ($operators as $operator => $value) {
                $conditions[] = $this->buildConditionPart($field, $operator, $value);
            }
        }

        return $conditions;
    }

    private function buildConditionPart(string $field, string $operator, mixed $value): string
    {
        $sqlOperator = $this->getSqlOperator($operator);

        if ($value === null) {
            if ($operator === Operator::EQ->value) {
                return "{$field} IS NULL";
            }

            if ($operator === Operator::NE->value) {
                return "{$field} IS NOT NULL";
            }

            throw new InvalidArgumentException("Оператор {$operator} не поддерживает NULL");
        }

        if ($operator === Operator::IN->value || $operator === Operator::NIN->value) {
            if (empty($value) === true || is_array($value) === false) {
                throw new InvalidArgumentException("Оператор {$operator} требует непустой массив");
            }

            $params = [];

            foreach ($value as $item) {
                $param = 'where_' . count($this->bindings);
                $params[] = ":$param";
                $this->bindings[$param] = $item;
            }

            return "{$field} {$sqlOperator} (" . implode(', ', $params) . ")";
        }

        if ($operator === Operator::LIKE->value) {
            $value = '%' . $value . '%';
        }

        $param = 'where_' . count($this->bindings);
        $this->bindings[$param] = $value;

        return "{$field} {$sqlOperator} :$param";
    }

    private function buildFilterFieldName(string $field): string
    {
        if (str_contains($field, '.') === false) {
            $field = $this->tmpResourceName . '.' . $field;
        }

        return $field;
    }

    private function getSqlOperator(string $operator): string
    {
        return match ($operator) {
            Operator::EQ->value => '=',
            Operator::NE->value => '!=',
            Operator::GT->value => '>',
            Operator::LT->value => '<',
            Operator::GTE->value => '>=',
            Operator::LTE->value => '<=',
            Operator::LIKE->value => 'LIKE',
            Operator::IN->value => 'IN',
            Operator::NIN->value => 'NOT IN',
            default => throw new InvalidArgumentException("Неизвестный оператор: {$operator}"),
        };
    }

    public function join(string $type, string|array $resource, string $on): static
    {
        $type = strtoupper($type);
        if (in_array($type, ['INNER', 'LEFT', 'RIGHT', 'FULL']) === false) {
            throw new InvalidArgumentException("Некорректный тип JOIN'а");
        }

        if (is_string($resource) === true) {
            $table = $this->escapeField($resource);

            $this->joins[] = "$type JOIN $table ON $on";

            return $this;
        }

        if (count($resource) !== 1) {
            throw new InvalidArgumentException("FROM с массивом должен содержать [alias => table]");
        }

        $alias = array_key_first($resource);
        $table = $resource[$alias];

        $table = $this->escapeField($table);
        $alias = $this->escapeField($alias);

        $this->joins[] = "$type JOIN $table AS $alias ON $on";

        return $this;
    }

    public function orderBy(array $columns): static
    {
        $orderParts = [];

        foreach ($columns as $column => $direction) {
            $columnName = '';

            $dir = 'ASC';

            $isNumericArray = is_int($column);

            $isStringDirection = is_string($direction);

            if ($isNumericArray === true && $isStringDirection === true) {
                $parts = preg_split('/\s+/', trim($direction), 2);

                $columnName = $parts[0];

                $dir = isset($parts[1]) ? strtoupper($parts[1]) : 'ASC';
            }

            if ($isNumericArray === false) {
                $columnName = $column;

                $dir = $isStringDirection ? strtoupper(trim($direction)) : 'ASC';
            }

            $isEmptyColumnName = empty($columnName);

            if ($isEmptyColumnName === true) {
                throw new InvalidArgumentException('Имя колонны должно быть заполнено');
            }

            $isValidDirection = in_array($dir, ['ASC', 'DESC']);

            if (false === $isValidDirection) {
                throw new InvalidArgumentException('Некорректный формат распределения');
            }

            $escapedColumn = $this->escapeField($columnName);

            $orderParts[] = "$escapedColumn $dir";
        }

        $hasOrderParts = empty($orderParts) === false;

        if ($hasOrderParts === true) {
            $this->orderBy = 'ORDER BY ' . implode(', ', $orderParts);
        }

        return $this;
    }

    public function limit(int $limit): static
    {
        if ($limit < 0) {
            throw new InvalidArgumentException('Лимит не может быть отрицательным');
        }

        $this->limit = 'LIMIT ' . $limit;

        return $this;
    }

    public function offset(int $offset): static
    {
        if ($offset < 0) {
            throw new InvalidArgumentException('Офсет не может быть отрицательным');
        }

        $this->offset = 'OFFSET ' . $offset;

        return $this;
    }

    public function getStatement(): StatementParameterInterface
    {
        if ($this->originalResourceName === null) {
            throw new InvalidArgumentException('Имя ресурса не задано');
        }

        if ($this->offset !== null) {
            if ($this->limit === null) {
                throw new InvalidArgumentException('Офсет нельзя задать без лимита');
            }
        }

        $sqlParts = [
            $this->select,
            $this->from,
            empty($this->joins) ? null : implode(' ', $this->joins),
            $this->where,
            $this->orderBy,
            $this->limit,
            $this->offset,
        ];

        $sqlParts = array_filter(
            $sqlParts,
            static fn(?string $part): bool => $part !== null && $part !== '',
        );

        $sql = str_replace(
            '`' . $this->tmpResourceName . '`',
            $this->originalResourceName,
            implode(' ', $sqlParts),
        );

        return new StatementParameter($sql, $this->bindings);
    }

    private function buildFieldName(string $field): string
    {
        if (stripos($field, ' AS ') !== false) {
            [$original, $alias] = explode(' AS ', $field, 2);
            $original = trim($original);

            if (str_contains($original, '.') === false) {
                $original = $this->tmpResourceName . '.' . $original;
            }

            return $original . ' AS ' . trim($alias);
        }

        return str_contains($field, '.') === true
            ? $field . ' AS ' . $field
            : $this->tmpResourceName . '.' . $field;
    }

    private function buildFields(array $fields): array
    {
        $result = [];

        foreach ($fields as $field) {
            $result[] = $this->buildFieldName($field);
        }

        return $result;
    }

    private function escapeField(string $field, bool $isAlias = false): string
    {
        if ($field === '*') {
            return $field;
        }

        if (str_contains($field, '.') === true && $isAlias === false) {
            $parts = explode('.', $field);
            $preparedParts = array_map(fn(string $part): string => $this->escapeField(trim($part)), $parts);

            return implode('.', $preparedParts);
        }

        return '`' . str_replace('`', '``', $field) . '`';
    }

    public function getRawSql(): string
    {
        $statement = $this->getStatement();
        $sql = $statement->sql;
        $replacements = [];

        foreach ($statement->bindings as $param => $value) {
            $replacements[':' . $param] = $this->formatRawSqlValue($value);
        }

        return preg_replace_callback(
            '/:[A-Za-z_][A-Za-z0-9_]*/',
            static fn(array $matches): string => $replacements[$matches[0]] ?? $matches[0],
            $sql,
        ) ?? $sql;
    }

    private function formatRawSqlValue(mixed $value): string
    {
        if ($value === null) {
            return 'NULL';
        }

        if (is_bool($value) === true) {
            return $value ? '1' : '0';
        }

        if (is_string($value) === false) {
            return (string) $value;
        }

        $escapedValue = str_replace('\\', '\\\\', $value);
        $escapedValue = str_replace("'", "''", $escapedValue);

        return "'" . $escapedValue . "'";
    }

    public function whereIn(string $column, array $values): static
    {
        return $this->where([
            $column => [Operator::IN->value => $values],
        ]);
    }
}
