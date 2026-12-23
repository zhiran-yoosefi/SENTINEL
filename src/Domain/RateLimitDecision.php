<?php

declare(strict_types=1);

namespace Sentinel\Domain;

final readonly class RateLimitDecision
{
    public function __construct(
        public bool $allowed,
        public int $remaining,
        public int $retryAfterSeconds,
    ) {
        if ($remaining < 0 || $retryAfterSeconds < 0) {
            throw new \InvalidArgumentException('Rate limit counters cannot be negative.');
        }
    }
}
