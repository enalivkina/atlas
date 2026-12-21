<?php

declare(strict_types=1);

namespace Atlas\tests\Unit\Http;

use Atlas\Http\Message;
use Atlas\Http\Stream;
use Codeception\PHPUnit\TestCase;

final class MessageTest extends TestCase
{
    public function testWithHeaderReplacesExistingHeaderCaseInsensitively(): void
    {
        $message = new Message(new Stream(''), ['Content-Type' => 'text/plain']);

        $updated = $message->withHeader('content-type', 'application/json');

        self::assertSame(['application/json'], $updated->getHeader('Content-Type'));
        self::assertSame(['text/plain'], $message->getHeader('Content-Type'));
        self::assertCount(1, $updated->getHeaders());
    }

    public function testWithHeaderAcceptsArrayOfValues(): void
    {
        $message = new Message(new Stream(''));
        $updated = $message->withHeader('X-Test', ['one', 'two']);

        self::assertSame(['one', 'two'], $updated->getHeader('X-Test'));
    }

    public function testWithAddedHeaderAppendsValues(): void
    {
        $message = new Message(new Stream(''), ['X-Test' => ['one']]);

        $updated = $message->withAddedHeader('x-test', 'two');

        self::assertSame(['one', 'two'], $updated->getHeader('X-Test'));
        self::assertSame(['one'], $message->getHeader('X-Test'));
    }

    public function testWithoutHeaderRemovesHeader(): void
    {
        $message = new Message(new Stream(''), ['X-Test' => 'value']);

        $updated = $message->withoutHeader('x-test');

        self::assertFalse($updated->hasHeader('X-Test'));
        self::assertSame([], $updated->getHeader('X-Test'));
        self::assertTrue($message->hasHeader('X-Test'));
    }

    public function testConstructorNormalizesSingleHeaderValueToArray(): void
    {
        $message = new Message(new Stream(''), ['X-Test' => 'value']);

        self::assertSame(['X-Test' => ['value']], $message->getHeaders());
    }

    public function testWithoutHeaderRemovesHeaderWithEmptyValueList(): void
    {
        $message = new Message(new Stream(''), ['X-Test' => []]);

        self::assertFalse($message->withoutHeader('X-Test')->hasHeader('X-Test'));
    }
}
