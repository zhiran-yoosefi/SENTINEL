<?php

declare(strict_types=1);

namespace Sentinel\Tests\Unit;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Sentinel\Domain\RateLimitDecision;

final class RateLimitDecisionTest extends TestCase
{
    public function test_allowed_decision_can_have_zero_remaining_tokens(): void
    {
        $decision = new RateLimitDecision(true, 0, 0);

        self::assertTrue($decision->allowed);
        self::assertSame(0, $decision->remaining);
    }

    public function test_denied_decision_requires_a_retry_delay(): void
    {
        $decision = new RateLimitDecision(false, 0, 3);

        self::assertFalse($decision->allowed);
        self::assertSame(3, $decision->retryAfterSeconds);
    }

    public function test_negative_counters_are_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new RateLimitDecision(false, -1, 1);
    }

    public function test_allowed_decision_cannot_have_a_retry_delay(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new RateLimitDecision(true, 1, 1);
    }

    public function test_denied_decision_requires_a_positive_retry_delay(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new RateLimitDecision(false, 0, 0);
    }
}
