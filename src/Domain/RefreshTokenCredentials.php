<?php

declare(strict_types=1);

namespace Sentinel\Domain;

use DateTimeImmutable;

final readonly class RefreshTokenCredentials
{
    public function __construct(
        public string $id,
        public string $familyId,
        public string $token,
        public DateTimeImmutable $expiresAt,
    ) {
    }
}
