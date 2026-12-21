<?php

declare(strict_types=1);

namespace Atlas\tests\Support\Queue;

use Redis;

final class FakeRedis extends Redis
{
    public array $sets = [];
    public array $sRemCalls = [];
    public array $delCalls = [];
    public string $blPopPayload = '';

    public function sMembers(string $key): Redis|array|false
    {
        return $this->sets[$key] ?? [];
    }

    public function sRem(string $key, mixed $value, mixed ...$otherValues): Redis|int|false
    {
        $this->sRemCalls[] = array_merge([$key, $value], $otherValues);

        return 1;
    }

    public function del(array|string $key, string ...$otherKeys): Redis|int|false
    {
        $keys = is_array($key) === true ? $key : [$key];
        $this->delCalls[] = array_merge($keys, $otherKeys);

        return 1;
    }

    public function blPop(
        array|string $key_or_keys,
        string|int|float $timeout_or_key,
        mixed ...$extra_args,
    ): Redis|array|false|null {
        return [$key_or_keys, $this->blPopPayload];
    }
}
