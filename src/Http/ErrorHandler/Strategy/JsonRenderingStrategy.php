<?php

declare(strict_types=1);

namespace Atlas\Http\ErrorHandler\Strategy;

use Atlas\Http\Exceptions\HttpException;
use Atlas\Logger\Contract\DebugTagStorageInterface;
use Throwable;

final readonly class JsonRenderingStrategy implements RenderingStrategyInterface
{
    public function __construct(
        private DebugTagStorageInterface $debugTagStorage,
    ) {}

    public function execute(Throwable $throwable): string
    {
        return json_encode([
            'message' => $this->getMessage($throwable),
            'x-debug-tag' =>  $this->debugTagStorage->getTag(),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    }

    private function getMessage(Throwable $throwable): string
    {
        if ($throwable instanceof HttpException === true) {
            return $throwable->getMessage();
        }

        if ($this->isDebugEnabled() === true) {
            return $throwable->getMessage();
        }

        return 'Внутренняя ошибка сервера';
    }

    private function isDebugEnabled(): bool
    {
        return filter_var(getenv('APP_DEBUG'), FILTER_VALIDATE_BOOLEAN) === true;
    }
}
