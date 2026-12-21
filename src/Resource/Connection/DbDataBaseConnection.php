<?php

declare(strict_types=1);

namespace Atlas\Resource\Connection;

use Atlas\Resource\Connection\Contract\DataBaseConnectionInterface;
use InvalidArgumentException;
use PDO;
use PDOStatement;
use Atlas\Resource\Query\QueryBuilderInterface;

final class DbDataBaseConnection implements DataBaseConnectionInterface
{
    private PDO $connection;
    private string $lastInsertId = '';

    public function __construct(array $config)
    {
        $dsn = sprintf(
            "mysql:host=%s;dbname=%s;charset=%s",
            $config['host'],
            $config['dbname'],
            $config['charset'],
        );

        $this->connection = new PDO(
            $dsn,
            $config['username'],
            $config['password'],
        );

        $this->connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->connection->setAttribute(PDO::MYSQL_ATTR_FOUND_ROWS, true);
    }

    public function select(QueryBuilderInterface $query): array
    {
        $statement = $this->executeQuery($query);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function selectOne(QueryBuilderInterface $query): ?array
    {
        $statement = $this->executeQuery($query);

        $result = $statement->fetch(PDO::FETCH_ASSOC);

        return $result ?: null;
    }

    public function selectColumn(QueryBuilderInterface $query): array
    {
        $statement = $this->executeQuery($query);

        return $statement->fetchAll(PDO::FETCH_COLUMN);
    }

    public function selectScalar(QueryBuilderInterface $query): mixed
    {
        $statement = $this->executeQuery($query);

        return $statement->fetchColumn();
    }

    public function update(string $resource, array $data, array $condition): int
    {
        if (empty($condition) === true) {
            throw new InvalidArgumentException('Условие обновления не может быть пустым');
        }

        if (empty($data) === true) {
            throw new InvalidArgumentException('Данные для обновления не могут быть пустыми');
        }

        $setParts = [];

        $bindings = [];

        foreach ($data as $key => $value) {
            $param = 'set_' . count($bindings);

            $setParts[] = $this->escapeIdentifier((string) $key) . " = :$param";

            $bindings[$param] = $value;
        }

        $whereParts = [];

        foreach ($condition as $key => $value) {
            $param = 'where_' . count($bindings);

            $whereParts[] = $this->escapeIdentifier((string) $key) . " = :$param";

            $bindings[$param] = $value;
        }

        $sql = 'UPDATE ' . $this->escapeIdentifier($resource)
            . ' SET ' . implode(', ', $setParts)
            . ' WHERE ' . implode(' AND ', $whereParts);

        $statement = $this->connection->prepare($sql);

        $statement->execute($bindings);

        return $statement->rowCount();
    }

    public function insert(string $resource, array $data): int
    {
        $columns = [];
        $params = [];
        $bindings = [];

        foreach ($data as $key => $value) {
            $parameter = 'insert_' . count($bindings);
            $columns[] = $this->escapeIdentifier((string) $key);
            $params[] = ':' . $parameter;
            $bindings[$parameter] = $value;
        }

        $sql = 'INSERT INTO ' . $this->escapeIdentifier($resource)
            . ' (' . implode(', ', $columns) . ') VALUES ('
            . implode(', ', $params) . ')';

        $statement = $this->connection->prepare($sql);

        $statement->execute($bindings);

        $lastInsertId = $this->connection->lastInsertId();

        if ($lastInsertId === false) {
            $this->lastInsertId = '';

            return 0;
        }

        $this->lastInsertId = $lastInsertId;

        return (int) $lastInsertId;
    }

    public function delete(string $resource, array $condition): int
    {
        if (empty($condition) === true) {
            throw new InvalidArgumentException('Условие удаления не может быть пустым');
        }

        $whereParts = [];

        $bindings = [];

        foreach ($condition as $key => $value) {
            $param = 'where_' . count($bindings);

            $whereParts[] = $this->escapeIdentifier((string) $key) . " = :$param";

            $bindings[$param] = $value;
        }

        $sql = 'DELETE FROM ' . $this->escapeIdentifier($resource)
            . ' WHERE ' . implode(' AND ', $whereParts);

        $statement = $this->connection->prepare($sql);

        $statement->execute($bindings);

        return $statement->rowCount();
    }

    public function getLastInsertId(): string
    {
        return $this->lastInsertId;
    }

    private function executeQuery(QueryBuilderInterface $query): PDOStatement
    {
        $statementParams = $query->getStatement();

        $statement = $this->connection->prepare($statementParams->sql);

        $statement->execute($statementParams->bindings);

        return $statement;
    }

    private function escapeIdentifier(string $identifier): string
    {
        $parts = explode('.', $identifier);
        $escapedParts = [];

        foreach ($parts as $part) {
            if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $part) !== 1) {
                throw new InvalidArgumentException("Некорректный идентификатор: {$identifier}");
            }

            $escapedParts[] = '`' . $part . '`';
        }

        return implode('.', $escapedParts);
    }
}
