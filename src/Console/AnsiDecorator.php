<?php

declare(strict_types=1);

namespace Atlas\Console;

final class AnsiDecorator
{
    public function decorate(string $message, array $format = []): string
    {
        $code = implode(';', $format);

        return "\033[0m" . ($code !== '' ? "\033[" . $code . 'm' : '') . $message . "\033[0m";
    }
}
