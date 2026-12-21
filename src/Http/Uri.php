<?php

declare(strict_types=1);

namespace Atlas\Http;

use Psr\Http\Message\UriInterface;

final class Uri implements UriInterface
{
    private const USER_INFO_CHARS = "A-Za-z0-9\\-._~!$&'()*+,;=:";
    private const PATH_CHARS = "A-Za-z0-9\\-._~!$&'()*+,;=:@/";
    private const QUERY_OR_FRAGMENT_CHARS = "A-Za-z0-9\\-._~!$&'()*+,;=:@/?";

    private string $scheme = '';
    private string $userInfo = '';
    private string $host = '';
    private ?int $port = null;
    private string $path = '';
    private string $query = '';
    private string $fragment = '';

    public function __construct(string $uri = '')
    {
        if ($uri === '') {
            return;
        }

        $parts = parse_url($uri);

        if ($parts === false) {
            throw new \InvalidArgumentException('Invalid URI');
        }

        $this->scheme = strtolower($parts['scheme'] ?? '');
        $this->host = strtolower($parts['host'] ?? '');
        $this->port = isset($parts['port']) === true ? (int) $parts['port'] : null;
        $this->path = self::encode($parts['path'] ?? '', self::PATH_CHARS);
        $this->query = self::encode($parts['query'] ?? '', self::QUERY_OR_FRAGMENT_CHARS);
        $this->fragment = self::encode($parts['fragment'] ?? '', self::QUERY_OR_FRAGMENT_CHARS);

        if (isset($parts['user']) === true) {
            $this->userInfo = self::encode($parts['user'], self::USER_INFO_CHARS);

            if (isset($parts['pass']) === true) {
                $this->userInfo .= ':' . self::encode($parts['pass'], self::USER_INFO_CHARS);
            }
        }
    }

    public function __toString(): string
    {
        $uri = '';

        if ($this->scheme !== '') {
            $uri .= $this->scheme . ':';
        }

        $authority = $this->getAuthority();

        if ($authority !== '') {
            $uri .= '//' . $authority;
        }

        if ($authority !== '' && $this->path !== '' && str_starts_with($this->path, '/') === false) {
            $uri .= '/';
        }

        $uri .= $this->path;

        if ($this->query !== '') {
            $uri .= '?' . $this->query;
        }

        if ($this->fragment !== '') {
            $uri .= '#' . $this->fragment;
        }

        return $uri;
    }

    public function getScheme(): string
    {
        return $this->scheme;
    }

    public function getAuthority(): string
    {
        $authority = '';

        if ($this->host === '') {
            return $authority;
        }

        if ($this->userInfo !== '') {
            $authority .= $this->userInfo . '@';
        }

        $authority .= $this->host;

        if ($this->port !== null) {
            if ($this->isDefaultPort() === true) {
                return $authority;
            }

            $authority .= ':' . $this->port;
        }

        return $authority;
    }

    public function getUserInfo(): string
    {
        return $this->userInfo;
    }

    public function getHost(): string
    {
        return $this->host;
    }

    public function getPort(): ?int
    {
        if ($this->isDefaultPort() === true) {
            return null;
        }

        return $this->port;
    }

    public function getPath(): string
    {
        return $this->path;
    }

    public function getQuery(): string
    {
        return $this->query;
    }

    public function getFragment(): string
    {
        return $this->fragment;
    }

    public function withScheme(string $scheme): UriInterface
    {
        $scheme = strtolower($scheme);

        if ($scheme !== '' && preg_match('/^[a-z][a-z0-9+.-]*$/', $scheme) !== 1) {
            throw new \InvalidArgumentException('Invalid URI scheme');
        }

        $clone = clone $this;
        $clone->scheme = $scheme;

        return $clone;
    }

    public function withUserInfo(string $user, ?string $password = null): UriInterface
    {
        $instance = clone $this;
        $instance->userInfo = self::encode($user, self::USER_INFO_CHARS);

        if ($password !== null) {
            $instance->userInfo .= ':' . self::encode($password, self::USER_INFO_CHARS);
        }

        return $instance;
    }

    public function withHost(string $host): UriInterface
    {
        $instance = clone $this;
        $instance->host = strtolower($host);

        return $instance;
    }

    public function withPort(?int $port): UriInterface
    {
        if ($port !== null && ($port < 1 || $port > 65535)) {
            throw new \InvalidArgumentException('Invalid URI port');
        }

        $instance = clone $this;
        $instance->port = $port;

        return $instance;
    }

    public function withPath(string $path): UriInterface
    {
        $instance = clone $this;
        $instance->path = self::encode($path, self::PATH_CHARS);

        return $instance;
    }

    public function withQuery(string $query): UriInterface
    {
        $instance = clone $this;
        $instance->query = self::encode(ltrim($query, '?'), self::QUERY_OR_FRAGMENT_CHARS);

        return $instance;
    }

    public function withFragment(string $fragment): UriInterface
    {
        $instance = clone $this;
        $instance->fragment = self::encode(ltrim($fragment, '#'), self::QUERY_OR_FRAGMENT_CHARS);

        return $instance;
    }

    private function isDefaultPort(): bool
    {
        if ($this->port === null) {
            return false;
        }

        if ($this->scheme === 'http') {
            return $this->port === 80;
        }

        if ($this->scheme === 'https') {
            return $this->port === 443;
        }

        return false;
    }

    private static function encode(string $value, string $allowedChars): string
    {
        $pattern = '/(?:[^' . preg_quote($allowedChars, '/') . ']++|%(?![A-Fa-f0-9]{2}))/';

        return preg_replace_callback(
            $pattern,
            static fn(array $matches): string => rawurlencode($matches[0]),
            $value,
        ) ?? $value;
    }
}
