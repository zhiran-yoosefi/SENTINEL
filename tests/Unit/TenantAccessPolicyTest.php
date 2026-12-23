<?php

declare(strict_types=1);

namespace Sentinel\Tests\Unit;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Sentinel\Domain\PermissionSet;
use Sentinel\Domain\TenantAccessPolicy;
use Sentinel\Domain\TenantPrincipal;
use Sentinel\Domain\TenantResource;

final class TenantAccessPolicyTest extends TestCase
{
    public function test_access_requires_matching_tenant_and_permission(): void
    {
        $principal = new TenantPrincipal('tenant-a', 'user-1', new PermissionSet(['invoice.read']));
        $resource = new TenantResource('tenant-a', 'invoice', 'invoice-42');

        self::assertTrue((new TenantAccessPolicy())->allows($principal, $resource, 'read'));
        self::assertFalse((new TenantAccessPolicy())->allows($principal, $resource, 'delete'));
    }

    public function test_permission_does_not_cross_tenant_boundaries(): void
    {
        $principal = new TenantPrincipal('tenant-a', 'user-1', new PermissionSet(['*.*']));
        $resource = new TenantResource('tenant-b', 'invoice', 'invoice-42');

        self::assertFalse((new TenantAccessPolicy())->allows($principal, $resource, 'read'));
    }

    public function test_empty_identity_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new TenantPrincipal('', 'user-1', new PermissionSet(['invoice.read']));
    }

    public function test_invalid_resource_type_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new TenantResource('tenant-a', 'Invoice', 'invoice-42');
    }
}
