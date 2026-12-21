<?php

declare(strict_types=1);

namespace Atlas\Http;

use Psr\Http\Message\MessageInterface;
use Psr\Http\Message\StreamInterface;

class Message implements MessageInterface
{
    protected array $headerNames = [];

    public function __construct(
        protected StreamInterface $body,
        protected array $headers = [],
        protected string $protocolVersion = '1.1',
    ) {
        $this->headers = [];

        foreach ($headers as $name => $value) {
            $this->assignHeader((string) $name, $value, true);
        }
    }

    public function getProtocolVersion(): string
    {
        return $this->protocolVersion;
    }

    public function withProtocolVersion(string $version): MessageInterface
    {
        $instance = clone $this;
        $instance->protocolVersion = $version;

        return $instance;
    }

    public function getHeaders(): array
    {
        return $this->headers;
    }

    public function hasHeader(string $name): bool
    {
        return array_key_exists(strtolower($name), $this->headerNames);
    }

    public function getHeader(string $name): array
    {
        if ($this->hasHeader($name) === false) {
            return [];
        }

        $headerName = $this->headerNames[strtolower($name)];

        return $this->headers[$headerName] ?? [];
    }

    public function getHeaderLine(string $name): string
    {
        return implode(', ', $this->getHeader($name));
    }

    public function withHeader(string $name, $value): MessageInterface
    {
        $instance = clone $this;
        $instance->assignHeader($name, $value, true);

        return $instance;
    }

    public function withAddedHeader(string $name, $value): MessageInterface
    {
        $instance = clone $this;
        $instance->assignHeader($name, $value, false);

        return $instance;
    }

    public function withoutHeader(string $name): MessageInterface
    {
        $instance = clone $this;

        if ($instance->hasHeader($name) === false) {
            return $instance;
        }

        $normalizedName = strtolower($name);
        unset($instance->headers[$instance->headerNames[$normalizedName]]);
        unset($instance->headerNames[$normalizedName]);

        return $instance;
    }

    private function assignHeader(string $name, string|array $value, bool $replace): void
    {
        $normalizedName = strtolower($name);
        $existingName = $this->headerNames[$normalizedName] ?? null;
        $values = $this->normalizeHeaderValues($value);

        if ($existingName !== null) {
            $existingValues = $this->headers[$existingName] ?? [];
            unset($this->headers[$existingName]);

            if ($replace === false) {
                $values = array_merge($existingValues, $values);
            }
        }

        $this->headers[$name] = $values;
        $this->headerNames[$normalizedName] = $name;
    }

    private function normalizeHeaderValues(string|array $value): array
    {
        $values = is_array($value) === true ? $value : [$value];
        $normalized = [];

        foreach ($values as $item) {
            $normalized[] = (string) $item;
        }

        return $normalized;
    }

    public function getBody(): StreamInterface
    {
        return $this->body;
    }

    public function withBody(StreamInterface $body): MessageInterface
    {
        $instance = clone $this;
        $instance->body = $body;

        return $instance;
    }
}
