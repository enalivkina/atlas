<?php

declare(strict_types=1);

namespace Atlas\Resource\Connection;

use Atlas\Resource\Connection\Contract\DataBaseConnectionInterface;
use Atlas\Resource\Exception\FileNotExistsException;
use Atlas\Resource\Exception\InvalidQueryException;
use Atlas\Resource\Query\File\StatementParameter;
use Atlas\Resource\Query\Operator;
use Atlas\Resource\Query\QueryBuilderInterface;

final class FileDataBaseConnection implements DataBaseConnectionInterface
{
    private ?string $lastInsertId = null;
    private array $operators;

    public function __construct(array $config)
    {
        $this->operators = [
            Operator::EQ->value => fn(string $item, string $compare): bool => $item === $compare,
            Operator::NE->value => fn(string $item, string $compare): bool => $item !== $compare,
            Operator::GT->value => fn(string $item, string $compare): bool => $item > $compare,
            Operator::GTE->value => fn(string $item, string $compare): bool => $item >= $compare,
            Operator::LT->value => fn(string $item, string $compare): bool => $item < $compare,
            Operator::LTE->value => fn(string $item, string $compare): bool => $item <= $compare,
            Operator::IN->value => fn(string $item, array $compare): bool => in_array($item, $compare) === true,
            Operator::NIN->value => fn(string $item, array $compare): bool => in_array($item, $compare) === false,
            Operator::LIKE->value => fn(string $item, string $compare): bool => str_contains($item, $compare) === true,
        ];
    }

    public function select(QueryBuilderInterface $query): array
    {
        $statement = $this->getStatement($query);
        $filepath = $this->getFilepath($statement->resource);

        return $this->withLock($filepath, LOCK_SH, function () use ($filepath, $statement): array {
            $data = $this->readArrayFromJasonFile($filepath);

            return $this->applyQueryParameters($data, $statement);
        });
    }

    public function selectOne(QueryBuilderInterface $query): null|array
    {
        return $this->select($query)[0] ?? null;
    }

    public function selectColumn(QueryBuilderInterface $query): array
    {
        $statement = $this->getStatement($query);

        if (count($statement->selectFields) !== 1) {
            throw new InvalidQueryException('Запрос должен содержать только одно поле, переданно: ' . count($statement->selectFields));
        }

        $result = $this->select($query);

        return array_map(fn($item) => $item[$statement->selectFields[0]] ?? null, $result);
    }

    public function selectScalar(QueryBuilderInterface $query): mixed
    {
        $result = $this->selectOne($query);

        if ($result === null) {
            return null;
        }

        return array_values($result)[0] ?? null;
    }

    public function update(string $resource, array $data, array $condition): int
    {
        $filepath = $this->getFilepath($resource);

        return $this->withLock($filepath, LOCK_EX, function () use ($filepath, $data, $condition): int {
            $existingData = $this->readArrayFromJasonFile($filepath);

            $updatedCount = 0;

            foreach ($existingData as $key => $item) {
                if ($this->matchCondition($item, $condition) === true) {
                    $existingData[$key] = array_merge($item, $data);
                    $updatedCount++;
                }
            }

            $this->writeArrayToJasonFile($filepath, $existingData);

            return $updatedCount;
        });
    }

    public function insert(string $resource, array $data): int
    {
        $filepath = $this->getFilepath($resource);

        return $this->withLock($filepath, LOCK_EX, function () use ($resource, $filepath, $data): int {
            $existingData = $this->readArrayFromJasonFile($filepath);
            $existingIds = [];

            foreach ($existingData as $item) {
                if (is_array($item) === false) {
                    throw new InvalidQueryException("Ресурс '$resource' содержит некорректную запись");
                }

                if (array_key_exists('id', $item) === true) {
                    $existingIds[] = (int) $item['id'];
                }
            }

            $insertingId = array_key_exists('id', $data) === true
                ? (int) $data['id']
                : ($existingIds === [] ? 1 : max($existingIds) + 1);

            if (in_array($insertingId, $existingIds, true) === true) {
                throw new InvalidQueryException("Запись с id = $insertingId уже существует в ресурсе '$resource'");
            }

            $data['id'] = $insertingId;
            $existingData[] = $data;

            $this->writeArrayToJasonFile($filepath, $existingData);

            $this->lastInsertId = (string) $insertingId;

            return $insertingId;
        });
    }

    public function delete(string $resource, array $condition): int
    {
        $filepath = $this->getFilepath($resource);

        return $this->withLock($filepath, LOCK_EX, function () use ($filepath, $condition): int {
            $existingData = $this->readArrayFromJasonFile($filepath);

            $filteredData = array_filter(
                $existingData,
                fn(array $item): bool => $this->matchCondition($item, $condition) === false,
            );
            $deletedCount = count($existingData) - count($filteredData);

            $this->writeArrayToJasonFile($filepath, array_values($filteredData));

            return $deletedCount;
        });
    }

    public function getLastInsertId(): string
    {
        return $this->lastInsertId ?? '';
    }

    private function getStatement(QueryBuilderInterface $queryBuilder): StatementParameter
    {
        $statement = $queryBuilder->getStatement();

        if ($statement instanceof StatementParameter === false) {
            throw new InvalidQueryException('Для файлового соединения требуется файловый query builder');
        }

        return $statement;
    }

    private function applyQueryParameters(array $data, StatementParameter $statement): array
    {
        if (empty($statement->whereClause) === false) {
            $data = array_filter($data, fn(array $item): bool => $this->matchCondition($item, $statement->whereClause));
        }

        if (empty($statement->orderByClause) === false) {
            $data = $this->sortData($data, $statement->orderByClause);
        }

        if ($statement->limit !== null || $statement->offset !== null) {
            $data = array_slice($data, $statement->offset ?? 0, $statement->limit);
        }

        if (empty($statement->selectFields) === false) {
            $flippedSelectFields = array_flip($statement->selectFields);

            $data = array_map(
                fn(array $item): array => array_intersect_key($item, $flippedSelectFields),
                $data,
            );
        }


        return array_values($data);
    }

    private function matchCondition(array $item, array $condition): bool
    {
        foreach ($condition as $field => $filterValue) {
            $itemValue = $item[$field] ?? null;
            $filterValue = is_array($filterValue) === true
                ? $filterValue
                : ['$eq' => $filterValue];

            if ($this->matchArrayCondition($filterValue, $itemValue) === false) {
                return false;
            }

        }

        return true;
    }

    private function matchArrayCondition(array $fieldFilters, mixed $itemValue): bool
    {
        foreach ($fieldFilters as $op => $value) {
            if (isset($this->operators[$op]) === false) {
                throw new \InvalidArgumentException("Оператор {$op} не поддерживается");
            }

            $isMatch = is_array($value) === true
                ? $this->operators[$op]((string) $itemValue, $value)
                : $this->operators[$op]((string) $itemValue, (string) $value);

            if ($isMatch === false) {
                return false;
            }
        }

        return true;
    }

    private function sortData(array $data, array $orderBy): array
    {
        usort($data, function (array $firstItem, array $secondItem) use ($orderBy): int {
            foreach ($orderBy as $field => $direction) {
                if (($firstItem[$field] ?? null) === ($secondItem[$field] ?? null)) {
                    continue;
                }

                $sortOrder = strtolower($direction) === 'desc' ? 1 : -1;

                return ($firstItem[$field] ?? null) < ($secondItem[$field] ?? null) ? $sortOrder : -$sortOrder;
            }

            return 0;
        });

        return $data;
    }

    private function getFilepath(string $filepath): string
    {
        if (file_exists($filepath) === false) {
            throw new FileNotExistsException("Файл $filepath не существует");
        }

        return $filepath;
    }

    private function writeArrayToJasonFile(string $filepath, array $data): void
    {
        $json = json_encode($data, JSON_THROW_ON_ERROR);
        $temporaryPath = tempnam(dirname($filepath), basename($filepath) . '.tmp.');

        if ($temporaryPath === false) {
            throw new \RuntimeException("Не удалось создать временный файл для '$filepath'");
        }

        try {
            if (file_put_contents($temporaryPath, $json) === false) {
                $message = error_get_last()['message'] ?? 'Не удалось записать файл';

                throw new \RuntimeException("Ошибка записи в файл '$filepath': $message");
            }

            $permissions = fileperms($filepath);

            if ($permissions !== false) {
                chmod($temporaryPath, $permissions & 0777);
            }

            if (rename($temporaryPath, $filepath) === false) {
                $message = error_get_last()['message'] ?? 'Не удалось заменить файл';

                throw new \RuntimeException("Ошибка записи в файл '$filepath': $message");
            }
        } finally {
            if (file_exists($temporaryPath) === true) {
                unlink($temporaryPath);
            }
        }
    }

    /**
     * @template T
     *
     * @param callable(): T $callback
     *
     * @return T
     */
    private function withLock(string $filepath, int $operation, callable $callback): mixed
    {
        $lockPath = $filepath . '.lock';
        $lockHandle = fopen($lockPath, 'c');

        if ($lockHandle === false) {
            throw new \RuntimeException("Не удалось открыть lock-файл '$lockPath'");
        }

        try {
            if (flock($lockHandle, $operation) === false) {
                throw new \RuntimeException("Не удалось захватить блокировку файла '$filepath'");
            }

            return $callback();
        } finally {
            flock($lockHandle, LOCK_UN);
            fclose($lockHandle);
        }
    }

    private function readArrayFromJasonFile(string $filepath): array
    {
        $content = file_get_contents($filepath);

        if ($content === false) {
            throw new \RuntimeException("Ошибка чтения файла '$filepath'");
        }

        $data = json_decode($content, true, flags: JSON_THROW_ON_ERROR);

        if (is_array($data) === false) {
            throw new InvalidQueryException("Файл '$filepath' должен содержать JSON-массив");
        }

        return $data;
    }
}
