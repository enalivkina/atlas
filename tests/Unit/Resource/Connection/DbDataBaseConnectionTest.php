<?php

declare(strict_types=1);

namespace Atlas\tests\Unit\Resource\Connection;

use Atlas\Resource\Connection\DbDataBaseConnection;
use Codeception\PHPUnit\TestCase;
use InvalidArgumentException;
use PDO;
use ReflectionClass;
use ReflectionProperty;

final class DbDataBaseConnectionTest extends TestCase
{
    private PDO $pdo;
    private DbDataBaseConnection $connection;

    protected function setUp(): void
    {
        $this->pdo = new PDO('sqlite::memory:');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->exec('CREATE TABLE users (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL)');

        $connection = (new ReflectionClass(DbDataBaseConnection::class))
            ->newInstanceWithoutConstructor();
        $connectionProperty = new ReflectionProperty(DbDataBaseConnection::class, 'connection');
        $connectionProperty->setValue($connection, $this->pdo);
        $this->connection = $connection;
    }

    public function testInsertReturnsIntegerLastInsertId(): void
    {
        $id = $this->connection->insert('users', ['name' => 'Alice']);

        self::assertSame(1, $id);
        self::assertSame('1', $this->connection->getLastInsertId());
    }

    public function testUpdateQuotesIdentifiersAndBindsValues(): void
    {
        $this->connection->insert('users', ['name' => 'Alice']);

        $affectedRows = $this->connection->update(
            'users',
            ['name' => "O'Reilly"],
            ['id' => 1],
        );
        $name = $this->pdo->query('SELECT name FROM users WHERE id = 1')->fetchColumn();

        self::assertSame(1, $affectedRows);
        self::assertSame("O'Reilly", $name);
    }

    public function testUpdateWithEmptyConditionThrowsAndKeepsRows(): void
    {
        $this->connection->insert('users', ['name' => 'Alice']);

        try {
            $this->connection->update('users', ['name' => 'Bob'], []);
            self::fail('Ожидалось InvalidArgumentException');
        } catch (InvalidArgumentException $exception) {
            self::assertSame('Условие обновления не может быть пустым', $exception->getMessage());
        }

        self::assertSame(1, (int) $this->pdo->query('SELECT COUNT(*) FROM users')->fetchColumn());
    }

    public function testDeleteWithEmptyConditionThrowsAndKeepsRows(): void
    {
        $this->connection->insert('users', ['name' => 'Alice']);

        try {
            $this->connection->delete('users', []);
            self::fail('Ожидалось InvalidArgumentException');
        } catch (InvalidArgumentException $exception) {
            self::assertSame('Условие удаления не может быть пустым', $exception->getMessage());
        }

        self::assertSame(1, (int) $this->pdo->query('SELECT COUNT(*) FROM users')->fetchColumn());
    }

    public function testRejectsInvalidTableIdentifier(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Некорректный идентификатор');

        $this->connection->update('users; DROP TABLE users', ['name' => 'Bob'], ['id' => 1]);
    }

    public function testRejectsInvalidColumnIdentifier(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Некорректный идентификатор');

        $this->connection->delete('users', ['id = 1 OR 1=1' => 1]);
    }
}
