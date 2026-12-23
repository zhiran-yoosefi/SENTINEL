<?php

declare(strict_types=1);

namespace Sentinel\Infrastructure\Redis;

final readonly class PhpRedisExecutor implements RedisCommandExecutor
{
    private \Redis $client;

    public function __construct(\Redis $client)
    {
        $this->client = $client;
    }

    public function evaluate(string $script, array $arguments, int $numberOfKeys): mixed
    {
        return $this->client->eval($script, $arguments, $numberOfKeys);
    }
}
