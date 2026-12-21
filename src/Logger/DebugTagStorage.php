<?php

declare(strict_types=1);

namespace Atlas\Logger;

use Atlas\Logger\Contract\DebugTagStorageInterface;

final class DebugTagStorage implements DebugTagStorageInterface
{
    private string $tag = '';

    public function getTag(): string
    {
        return $this->tag;
    }

    public function setTag(string $tag): void
    {
        $this->tag = $tag;
    }
}
