<?php

declare(strict_types=1);

namespace Atlas\tests\Unit\Http;

use Atlas\Http\Uri;
use Codeception\PHPUnit\TestCase;

final class UriTest extends TestCase
{
    public function testNormalizesAndEncodesComponents(): void
    {
        $uri = new Uri('HTTP://Example.COM:80/a b?q=a b#f g');

        self::assertSame('http', $uri->getScheme());
        self::assertSame('example.com', $uri->getHost());
        self::assertNull($uri->getPort());
        self::assertSame('/a%20b', $uri->getPath());
        self::assertSame('q=a%20b', $uri->getQuery());
        self::assertSame('f%20g', $uri->getFragment());
        self::assertSame('http://example.com/a%20b?q=a%20b#f%20g', (string) $uri);
    }

    public function testKeepsNonDefaultPort(): void
    {
        $uri = new Uri('https://example.com:8443/users');

        self::assertSame(8443, $uri->getPort());
        self::assertSame('https://example.com:8443/users', (string) $uri);
    }

    public function testEncodesUserInfo(): void
    {
        $uri = (new Uri('https://example.com'))->withUserInfo('user name', 'p@ss');

        self::assertSame('user%20name:p%40ss', $uri->getUserInfo());
        self::assertSame('https://user%20name:p%40ss@example.com', (string) $uri);
    }

    public function testWithQueryAndFragmentRemoveLeadingDelimiters(): void
    {
        $uri = (new Uri('https://example.com'))
            ->withQuery('?a=1')
            ->withFragment('#section');

        self::assertSame('a=1', $uri->getQuery());
        self::assertSame('section', $uri->getFragment());
    }
}
