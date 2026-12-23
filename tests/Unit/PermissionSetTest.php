<?php

declare(strict_types=1);

namespace Sentinel\Tests\Unit;

use InvalidArgumentException;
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

    public function test_global_wildcard_grants_every_valid_permission(): void
    {
        $set = new PermissionSet(['*.*']);

        self::assertTrue($set->allows('invoice.read'));
        self::assertTrue($set->allows('admin.delete'));
    }

    public function test_unknown_and_malformed_permissions_are_denied(): void
    {
        self::assertFalse((new PermissionSet([]))->allows('admin.delete'));
        self::assertFalse((new PermissionSet(['invoice.read']))->allows('not-valid'));
    }

    public function test_malformed_grants_are_rejected_at_construction(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new PermissionSet(['invoice']);
    }

    public function test_unsupported_action_wildcard_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new PermissionSet(['*.read']);
    }
}
