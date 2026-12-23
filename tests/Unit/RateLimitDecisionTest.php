<?php

declare(strict_types=1);

namespace Sentinel\Tests\Unit;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Sentinel\Domain\RateLimitDecision;

final class RateLimitDecisionTest extends TestCase
{
    public function test_valid_decision_preserves_its_values(): void
    {
        $decision = new RateLimitDecision(true, 4, 0);

        self::assertTrue($decision->allowed);
        self::assertSame(4, $decision->remaining);
        self::assertSame(0, $decision->retryAfterSeconds);
    }

    public function test_negative_counters_are_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new RateLimitDecision(false, -1, 5);
    }
}
