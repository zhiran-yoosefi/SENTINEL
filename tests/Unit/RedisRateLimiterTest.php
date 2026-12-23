<?php

declare(strict_types=1);

namespace Sentinel\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Sentinel\Infrastructure\Redis\RedisCommandExecutor;
use Sentinel\Infrastructure\Redis\RedisRateLimiter;

final class RedisRateLimiterTest extends TestCase
{
    public function test_it_executes_the_lua_script_and_returns_a_decision(): void
    {
        $redis = new class implements RedisCommandExecutor
        {
            /** @var list<string|int|float> */
            public array $arguments = [];

            public function evaluate(string $script, array $arguments, int $numberOfKeys): mixed
            {
                $this->arguments = $arguments;

                return [1, 4, 0];
            }
        };

        $limiter = new RedisRateLimiter($redis, 'return {1, 4, 0}');
        $decision = $limiter->consume('user:42', 5, 1.5);

        self::assertTrue($decision->allowed);
        self::assertSame(4, $decision->remaining);
        self::assertSame(0, $decision->retryAfterSeconds);
        self::assertCount(5, $redis->arguments);
        self::assertStringStartsWith('sentinel:rate:', $redis->arguments[0]);
    }

    public function test_it_rejects_an_invalid_redis_response(): void
    {
        $redis = new class implements RedisCommandExecutor {
            public function evaluate(string $script, array $arguments, int $numberOfKeys): mixed
            {
                return ['allowed', 0, 0];
            }
        };

        $limiter = new RedisRateLimiter($redis, 'return {}');

        $this->expectException(\RuntimeException::class);
        $limiter->consume('user:42', 5, 1.0);
    }
}
