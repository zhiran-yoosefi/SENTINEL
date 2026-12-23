<?php

declare(strict_types=1);

namespace Sentinel\Infrastructure\Redis;

use InvalidArgumentException;
use RuntimeException;
use Sentinel\Domain\RateLimitDecision;

final readonly class RedisRateLimiter
{
    public function __construct(
        private RedisCommandExecutor $redis,
        private string $script,
        private string $keyPrefix = 'sentinel:rate:',
    ) {
        if (trim($script) === '' || $keyPrefix === '') {
            throw new InvalidArgumentException('A Lua script and non-empty key prefix are required.');
        }
    }

    public function consume(
        string $identity,
        int $capacity,
        float $refillPerSecond,
        int $cost = 1,
    ): RateLimitDecision {
        if ($identity === '' || str_contains($identity, "\0")) {
            throw new InvalidArgumentException('Rate-limit identity must be a non-empty string.');
        }

        if ($capacity < 1 || is_finite($refillPerSecond) === false || $refillPerSecond <= 0
            || $cost < 1 || $cost > $capacity) {
            throw new InvalidArgumentException('Invalid token-bucket configuration.');
        }

        $key = sprintf('%s%s', $this->keyPrefix, hash('sha256', $identity));
        $now = (int) floor(microtime(true) * 1000);

        $result = $this->redis->evaluate(
            $this->script,
            [$key, $capacity, $refillPerSecond, $now, $cost],
            1,
        );

        if (is_array($result) === false || count($result) !== 3) {
            throw new RuntimeException('Redis returned an invalid token-bucket response.');
        }

        [$allowed, $remaining, $retryAfter] = array_map(
            static fn (mixed $value): int => filter_var($value, FILTER_VALIDATE_INT) !== false
                ? (int) $value
                : throw new RuntimeException('Redis returned a non-integer token-bucket value.'),
            array_values($result),
        );

        if (in_array($allowed, [0, 1], true) === false || $remaining < 0 || $retryAfter < 0
            || ($allowed === 1 && $retryAfter !== 0)
            || ($allowed === 0 && $retryAfter < 1)) {
            throw new RuntimeException('Redis returned an inconsistent token-bucket decision.');
        }

        return new RateLimitDecision($allowed === 1, $remaining, $retryAfter);
    }
}
