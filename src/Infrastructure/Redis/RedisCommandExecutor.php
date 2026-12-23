<?php

declare(strict_types=1);

namespace Sentinel\Infrastructure\Redis;

interface RedisCommandExecutor
{
    /** @param list<string|int|float> $arguments */
    public function evaluate(string $script, array $arguments, int $numberOfKeys): mixed;
}
