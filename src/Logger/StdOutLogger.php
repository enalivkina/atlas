<?php

declare(strict_types=1);

namespace Atlas\Logger;

final class StdOutLogger extends AbstractLogger
{
    private $stdOut;

    public function __construct(
        private readonly LogStateProcessor $processor,
    ) {
        $this->stdOut = fopen('php://stdout', 'w');
    }

    protected function formatMessage(string $level, mixed $message): string
    {
        $data = $this->processor->process(message: $message, level: $level)->toArray();

        return json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    protected function writeLog(string $log): void
    {
        fwrite($this->stdOut, $log . PHP_EOL);
    }
}
