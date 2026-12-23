<?php

declare(strict_types=1);

namespace Sentinel\Infrastructure\Redis;

final readonly class PhpRedisExecutor implements RedisCommandExecutor
{
    public function __construct(private \Redis $client)
    {
    }

    public function evaluate(string $script, array $arguments, int $numberOfKeys): mixed
    {
        return $this->client->eval($script, $arguments, $numberOfKeys);
    }
}
