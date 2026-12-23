<?php

declare(strict_types=1);

namespace Sentinel\Domain;

final readonly class TenantPrincipal
{
    public function __construct(
        public string $tenantId,
        public string $subjectId,
        public PermissionSet $permissions,
    ) {
        if (trim($tenantId) === '' || trim($subjectId) === '') {
            throw new \InvalidArgumentException('Tenant and subject identifiers are required.');
        }
    }
}
