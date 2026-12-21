<?php

declare(strict_types=1);

namespace Atlas\tests\Unit\Validator\Rule;

use Atlas\Resource\Connection\Contract\DataBaseConnectionInterface;
use Atlas\Resource\Query\MySql\DbQueryBuilder;
use Atlas\Resource\Query\Operator;
use Atlas\Resource\Query\QueryBuilderInterface;
use Atlas\Validator\Exception\ValidationException;
use Atlas\Validator\Rule\UniqueValidator;
use Codeception\PHPUnit\TestCase;

final class UniqueValidatorTest extends TestCase
{
    public function testExcludesCurrentRecordFromQuery(): void
    {
        $connection = $this->createMock(DataBaseConnectionInterface::class);
        $queryBuilder = new DbQueryBuilder();
        $validator = new UniqueValidator($connection, $queryBuilder);

        $connection->expects(self::once())
            ->method('selectOne')
            ->with(self::callback(static function (QueryBuilderInterface $query): bool {
                $statement = $query->getStatement();

                self::assertSame(
                    'SELECT `users`.* FROM `users` WHERE `users`.`email` = :where_0 AND `users`.`id` != :where_1',
                    $statement->sql,
                );
                self::assertSame(['where_0' => 'alice@example.com', 'where_1' => 5], $statement->bindings);

                return true;
            }))
            ->willReturn(null);

        $validator->validate('alice@example.com', [
            'resource' => 'users',
            'target' => 'email',
            'exclude' => ['id' => [Operator::NE->value => 5]],
        ]);
    }

    public function testThrowsWhenAnotherRecordHasSameValue(): void
    {
        $connection = $this->createMock(DataBaseConnectionInterface::class);
        $validator = new UniqueValidator($connection, new DbQueryBuilder());
        $connection->method('selectOne')->willReturn(['id' => 2]);

        $this->expectException(ValidationException::class);

        $validator->validate('alice@example.com', [
            'resource' => 'users',
            'target' => 'email',
        ]);
    }
}
