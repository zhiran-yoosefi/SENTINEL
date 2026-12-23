<?php

declare(strict_types=1);

namespace Sentinel\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Sentinel\Domain\PermissionSet;

final class PermissionSetTest extends TestCase
{
    public function test_exact_and_resource_wildcard_permissions_are_supported(): void
    {
        $set = new PermissionSet(['invoice.read', 'report.*']);
        self::assertTrue($set->allows('invoice.read'));
        self::assertFalse($set->allows('invoice.delete'));
        self::assertTrue($set->allows('report.export'));
    }

    public function test_unknown_permissions_are_denied_by_default(): void
    {
        self::assertFalse((new PermissionSet([]))->allows('admin.delete'));
    }
}