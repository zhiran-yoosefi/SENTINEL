<?php

declare(strict_types=1);

namespace Sentinel\Domain;

final class TenantAccessPolicy
{
    public function allows(
        TenantPrincipal $principal,
        TenantResource $resource,
        string $action,
    ): bool {
        if (! hash_equals($principal->tenantId, $resource->tenantId)) {
            return false;
        }

        return $principal->permissions->allows(sprintf('%s.%s', $resource->resourceType, $action));
    }
}
