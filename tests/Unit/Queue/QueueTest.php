<?php

declare(strict_types=1);

namespace Atlas\tests\Unit\Queue;

use Atlas\Queue\Queue;
use Atlas\Queue\RedisClient;
use Atlas\tests\Support\Queue\FakeRedis;
use Atlas\tests\Support\Queue\TestJob;
use Atlas\tests\Support\Queue\UnsafeJob;
use Codeception\PHPUnit\TestCase;
use ReflectionClass;
use ReflectionProperty;

final class QueueTest extends TestCase
{
    protected function setUp(): void
    {
        UnsafeJob::$wakeupCalled = false;
    }

    public function testPopReturnsDeserializedJob(): void
    {
        $job = new TestJob('payload');
        $queue = $this->createQueue(serialize($job));

        $poppedJob = $queue->pop();

        self::assertInstanceOf(TestJob::class, $poppedJob);
        self::assertSame('payload', $poppedJob->value);
    }

    public function testPopDoesNotUnserializeArbitraryClass(): void
    {
        $queue = $this->createQueue(serialize(new UnsafeJob()));

        self::assertNull($queue->pop());
        self::assertFalse(UnsafeJob::$wakeupCalled);
    }

    public function testPopDoesNotUnserializeArbitraryNestedClass(): void
    {
        $job = new TestJob('payload');
        $job->nested = new UnsafeJob();
        $queue = $this->createQueue(serialize($job));

        self::assertNull($queue->pop());
        self::assertFalse(UnsafeJob::$wakeupCalled);
    }

    public function testPopReturnsNullForMalformedPayload(): void
    {
        $queue = $this->createQueue('not a serialized job');

        self::assertNull($queue->pop());
    }

    private function createQueue(string $payload): Queue
    {
        $redis = new FakeRedis();
        $redis->blPopPayload = $payload;
        $client = (new ReflectionClass(RedisClient::class))->newInstanceWithoutConstructor();
        $redisProperty = new ReflectionProperty(RedisClient::class, 'redis');
        $redisProperty->setValue($client, $redis);

        return new Queue($client, 'jobs');
    }
}
