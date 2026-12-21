<?php

declare(strict_types=1);

namespace Atlas\tests\Unit\Http;

use Atlas\Http\Stream;
use Codeception\PHPUnit\TestCase;

final class StreamTest extends TestCase
{
    public function testStringStreamIsReadableFromStart(): void
    {
        $stream = new Stream('Atlas');

        self::assertSame('Atlas', $stream->getContents());
        self::assertSame(5, $stream->getSize());
    }

    public function testSizeReflectsWrittenData(): void
    {
        $stream = new Stream('');
        $stream->write('Atlas');

        self::assertSame(5, $stream->getSize());
    }

    public function testSizeAndStringAreEmptyAfterDetach(): void
    {
        $stream = new Stream('Atlas');
        $stream->detach();

        self::assertNull($stream->getSize());
        self::assertSame('', (string) $stream);
    }
}
