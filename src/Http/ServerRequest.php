<?php

declare(strict_types=1);

namespace Atlas\Http;

use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\StreamInterface;
use Psr\Http\Message\UploadedFileInterface;
use Psr\Http\Message\UriInterface;

final class ServerRequest extends Message implements ServerRequestInterface
{
    private null|array|object $parsedBody = null;
    private ?string $requestTarget = null;
    private array $queryParams = [];
    private array $cookieParams = [];
    private array $uploadedFiles = [];
    private array $attributes = [];

    public static function fromGlobals(): self
    {
        $parsedBody = $_POST;
        $contentType = $_SERVER['CONTENT_TYPE'] ?? $_SERVER['HTTP_CONTENT_TYPE'] ?? '';
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $rawBody = (string) file_get_contents('php://input');

        if (
            in_array($method, ['PUT', 'PATCH'], true) === true
            && stripos($contentType, 'application/x-www-form-urlencoded') !== false
        ) {
            parse_str($rawBody, $parsedBody);
        }

        if (stripos($contentType, 'application/json') !== false) {
            $decoded = json_decode($rawBody, true);

            if (is_array($decoded) === true) {
                $parsedBody = $decoded;
            }
        }

        $uri = new Uri((string) ($_SERVER['REQUEST_URI'] ?? '/'));
        $body = new Stream(fopen('php://input', 'rb'));
        $headers = [];

        foreach ($_SERVER as $key => $value) {
            if (str_starts_with($key, 'HTTP_') === true) {
                $name = self::getHeaderName(substr($key, 5));
                $headers[$name] = (string) $value;
            }
        }

        if (isset($_SERVER['CONTENT_TYPE']) === true) {
            $headers['Content-Type'] = (string) $_SERVER['CONTENT_TYPE'];
        }

        if (isset($_SERVER['CONTENT_LENGTH']) === true) {
            $headers['Content-Length'] = (string) $_SERVER['CONTENT_LENGTH'];
        }

        $protocolVersion = (string) ($_SERVER['SERVER_PROTOCOL'] ?? '1.1');

        if (str_starts_with($protocolVersion, 'HTTP/') === true) {
            $protocolVersion = substr($protocolVersion, 5);
        }

        $request = new self(
            uri: $uri,
            body: $body,
            headers: $headers,
            protocolVersion: $protocolVersion,
            method: $method,
            serverParams: $_SERVER,
        );

        return $request
            ->withQueryParams($_GET)
            ->withCookieParams($_COOKIE)
            ->withParsedBody($parsedBody)
            ->withUploadedFiles(self::normalizeUploadedFiles($_FILES));
    }

    public function __construct(
        private UriInterface $uri,
        StreamInterface $body,
        array $headers = [],
        string $protocolVersion = '1.1',
        private string $method = 'GET',
        private readonly array $serverParams = [],
    ) {
        parent::__construct(
            body: $body,
            headers: $headers,
            protocolVersion: $protocolVersion,
        );

        $this->trySetHostFromUri();
    }

    public function getRequestTarget(): string
    {
        if ($this->requestTarget !== null) {
            return $this->requestTarget;
        }

        if ('' === $target = $this->uri->getPath()) {
            $target = '/';
        }

        if ('' !== $this->uri->getQuery()) {
            $target .= '?' . $this->uri->getQuery();
        }

        return $target;
    }

    public function withRequestTarget(string $requestTarget): RequestInterface
    {
        $instance = clone $this;
        $instance->requestTarget = $requestTarget;

        return $instance;
    }

    public function getMethod(): string
    {
        return $this->method;
    }

    public function withMethod(string $method): RequestInterface
    {
        $instance = clone $this;
        $instance->method = $method;

        return $instance;
    }

    public function getUri(): UriInterface
    {
        return $this->uri;
    }

    public function withUri(UriInterface $uri, bool $preserveHost = false): RequestInterface
    {
        $instance = clone $this;
        $instance->uri = $uri;
        $instance->trySetHostFromUri($preserveHost);

        return $instance;
    }

    public function getServerParams(): array
    {
        return $this->serverParams;
    }

    public function getCookieParams(): array
    {
        return $this->cookieParams;
    }

    public function withCookieParams(array $cookies): ServerRequestInterface
    {
        $instance = clone $this;
        $instance->cookieParams = $cookies;

        return $instance;
    }

    public function getQueryParams(): array
    {
        return $this->queryParams;
    }

    public function withQueryParams(array $query): ServerRequestInterface
    {
        $instance = clone $this;
        $instance->queryParams = $query;

        return $instance;
    }

    public function getUploadedFiles(): array
    {
        return $this->uploadedFiles;
    }

    public function withUploadedFiles(array $uploadedFiles): ServerRequestInterface
    {
        $this->validateUploadedFiles($uploadedFiles);

        $instance = clone $this;
        $instance->uploadedFiles = $uploadedFiles;

        return $instance;
    }

    public function getParsedBody(): object|array|null
    {
        return $this->parsedBody;
    }

    public function withParsedBody($data): ServerRequestInterface
    {
        $instance = clone $this;

        /** @var mixed $parsedBody */
        $parsedBody = $data;

        if (is_array($parsedBody) === false && is_object($parsedBody) === false && $parsedBody !== null) {
            throw new \InvalidArgumentException('Тело запроса должно быть массивом, объектом или null');
        }

        $instance->parsedBody = $parsedBody;

        return $instance;
    }

    public function getAttributes(): array
    {
        return $this->attributes;
    }

    public function getAttribute(string $name, $default = null): mixed
    {
        if (array_key_exists($name, $this->attributes) === true) {
            return $this->attributes[$name];
        }

        return $default;
    }

    public function withAttribute(string $name, mixed $value): ServerRequestInterface
    {
        $instance = clone $this;
        $instance->attributes[$name] = $value;

        return $instance;
    }

    public function withoutAttribute(string $name): ServerRequestInterface
    {
        $instance = clone $this;
        unset($instance->attributes[$name]);

        return $instance;
    }

    private function trySetHostFromUri(bool $preserveHost = false): void
    {
        $host = $this->uri->getHost();

        if ($host === '') {
            return;
        }

        if ($preserveHost === true && $this->getHeader('Host') !== []) {
            return;
        }

        $port = $this->uri->getPort();

        if ($port !== null) {
            $host .= ':' . $port;
        }

        if (isset($this->headerNames['host']) === true) {
            unset($this->headers[$this->headerNames['host']]);
        }

        $this->headerNames['host'] = 'Host';
        $this->headers['Host'] = [$host];
    }

    private static function getHeaderName(string $serverKey): string
    {
        return str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', $serverKey))));
    }

    private static function normalizeUploadedFiles(array $files): array
    {
        $normalized = [];

        foreach ($files as $fieldName => $file) {
            if (array_key_exists('error', $file) === false) {
                $normalized[$fieldName] = self::normalizeUploadedFiles($file);
                continue;
            }

            if (is_array($file['error']) === true) {
                $normalized[$fieldName] = self::normalizeUploadedFileTree($file);
                continue;
            }

            $normalized[$fieldName] = self::createUploadedFile($file);
        }

        return $normalized;
    }

    private static function normalizeUploadedFileTree(array $file): array
    {
        $normalized = [];

        foreach (array_keys($file['error']) as $key) {
            $entry = [
                'name' => $file['name'][$key] ?? null,
                'type' => $file['type'][$key] ?? null,
                'tmp_name' => $file['tmp_name'][$key] ?? '',
                'error' => $file['error'][$key] ?? UPLOAD_ERR_NO_FILE,
                'size' => $file['size'][$key] ?? null,
            ];

            if (is_array($entry['error']) === true) {
                $normalized[$key] = self::normalizeUploadedFileTree($entry);
                continue;
            }

            $normalized[$key] = self::createUploadedFile($entry);
        }

        return $normalized;
    }

    private static function createUploadedFile(array $file): UploadedFile
    {
        $size = $file['size'] ?? null;

        return new UploadedFile(
            filePath: (string) ($file['tmp_name'] ?? ''),
            size: $size === null ? null : (int) $size,
            error: (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE),
            clientFilename: isset($file['name']) === true ? (string) $file['name'] : null,
            clientMediaType: isset($file['type']) === true ? (string) $file['type'] : null,
        );
    }

    private function validateUploadedFiles(array $uploadedFiles): void
    {
        foreach ($uploadedFiles as $uploadedFile) {
            if (is_array($uploadedFile) === true) {
                $this->validateUploadedFiles($uploadedFile);
                continue;
            }

            if ($uploadedFile instanceof UploadedFileInterface === false) {
                throw new \InvalidArgumentException('Загруженный файл должен реализовывать UploadedFileInterface');
            }
        }
    }
}
