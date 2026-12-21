<?php

declare(strict_types=1);

namespace Atlas\tests\Unit\Queue;

use Atlas\Queue\RedisClient;
use Atlas\tests\Support\Queue\FakeRedis;
use Codeception\PHPUnit\TestCase;
use ReflectionClass;
use ReflectionProperty;

final class RedisClientTest extends TestCase
{
    public function testDeleteMembersRemovesSetMembersWithSRem(): void
    {
        $redis = new FakeRedis();
        $redis->sets['roles'] = ['admin', 'editor'];
        $client = $this->createClient($redis);

        $client->deleteMembers('roles');

        self::assertSame([['roles', 'admin', 'editor']], $redis->sRemCalls);
        self::assertSame([], $redis->delCalls);
    }

    public function testDeleteMembersDoesNothingForEmptySet(): void
    {
        $redis = new FakeRedis();
        $redis->sets['roles'] = [];
        $client = $this->createClient($redis);

        $client->deleteMembers('roles');

        self::assertSame([], $redis->sRemCalls);
        self::assertSame([], $redis->delCalls);
    }

    private function createClient(FakeRedis $redis): RedisClient
    {
        $client = (new ReflectionClass(RedisClient::class))->newInstanceWithoutConstructor();
        $redisProperty = new ReflectionProperty(RedisClient::class, 'redis');
        $redisProperty->setValue($client, $redis);

        return $client;
    }
}
