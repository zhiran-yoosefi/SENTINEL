<?php

declare(strict_types=1);

namespace Sentinel\Domain;

final readonly class TenantResource
{
    public function __construct(
        public string $tenantId,
        public string $resourceType,
        public string $resourceId,
    ) {
        if (trim($tenantId) === '' || trim($resourceId) === '') {
            throw new \InvalidArgumentException('Tenant and resource identifiers are required.');
        }

        if (preg_match('/^[a-z][a-z0-9_-]*$/', $resourceType) !== 1) {
            throw new \InvalidArgumentException('Resource type must be a lowercase identifier.');
        }
    }
}
