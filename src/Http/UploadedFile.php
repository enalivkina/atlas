<?php

declare(strict_types=1);

namespace Atlas\Http;

use InvalidArgumentException;
use Psr\Http\Message\StreamInterface;
use Psr\Http\Message\UploadedFileInterface;
use RuntimeException;

final class UploadedFile implements UploadedFileInterface
{
    private ?StreamInterface $stream = null;
    private bool $moved = false;

    public function __construct(
        private readonly string $filePath,
        private readonly ?int $size,
        private readonly int $error,
        private readonly ?string $clientFilename,
        private readonly ?string $clientMediaType,
    ) {}

    public function getStream(): StreamInterface
    {
        if ($this->moved === true) {
            throw new RuntimeException('Загруженный файл уже перемещён');
        }

        if ($this->error !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Невозможно получить поток файла с ошибкой загрузки');
        }

        if ($this->stream !== null) {
            return $this->stream;
        }

        $resource = fopen($this->filePath, 'rb');

        if ($resource === false) {
            throw new RuntimeException("Невозможно открыть загруженный файл '{$this->filePath}'");
        }

        $this->stream = new Stream($resource);

        return $this->stream;
    }

    public function moveTo(string $targetPath): void
    {
        if ($this->moved === true) {
            throw new RuntimeException('Загруженный файл уже перемещён');
        }

        if ($targetPath === '') {
            throw new InvalidArgumentException('Путь назначения не может быть пустым');
        }

        if ($this->error !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Невозможно переместить файл с ошибкой загрузки');
        }

        $moved = is_uploaded_file($this->filePath) === true
            ? move_uploaded_file($this->filePath, $targetPath)
            : rename($this->filePath, $targetPath);

        if ($moved === false) {
            throw new RuntimeException("Невозможно переместить файл в '{$targetPath}'");
        }

        $this->moved = true;
    }

    public function getSize(): ?int
    {
        return $this->size;
    }

    public function getError(): int
    {
        return $this->error;
    }

    public function getClientFilename(): ?string
    {
        return $this->clientFilename;
    }

    public function getClientMediaType(): ?string
    {
        return $this->clientMediaType;
    }
}
