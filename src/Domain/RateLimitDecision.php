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

        if ($allowed && $retryAfterSeconds !== 0) {
            throw new \InvalidArgumentException('An allowed request cannot have a retry delay.');
        }

        if (! $allowed && $retryAfterSeconds === 0) {
            throw new \InvalidArgumentException('A denied request must include a positive retry delay.');
        }
    }
}
