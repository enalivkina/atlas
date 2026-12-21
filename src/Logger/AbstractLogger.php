<?php

declare(strict_types=1);

namespace Atlas\Logger;

use Atlas\Logger\Contract\LoggerInterface;
use Atlas\Logger\Enum\LogLevel;

abstract class AbstractLogger implements LoggerInterface
{
    public function critical(mixed $message): void
    {
        $this->log(LogLevel::CRITICAL->value, $message);
    }

    public function error(mixed $message): void
    {
        $this->log(LogLevel::ERROR->value, $message);
    }

    public function warning(mixed $message): void
    {
        $this->log(LogLevel::WARNING->value, $message);
    }

    public function info(mixed $message): void
    {
        $this->log(LogLevel::INFO->value, $message);
    }

    public function debug(mixed $message): void
    {
        $this->log(LogLevel::DEBUG->value, $message);
    }

    abstract protected function formatMessage(string $level, mixed $message): string;

    abstract protected function writeLog(string $log): void;

    private function log(string $level, mixed $message): void
    {
        $log = $this->formatMessage($level, $message);
        $this->writeLog($log);
    }
}
