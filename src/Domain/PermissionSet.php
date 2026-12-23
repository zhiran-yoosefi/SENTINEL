<?php

declare(strict_types=1);

namespace Sentinel\Domain;

final readonly class PermissionSet
{
    /** @param list<string> $permissions */
    public function __construct(private array $permissions)
    {
        foreach ($permissions as $permission) {
            if (!preg_match('/^[a-z][a-z0-9_-]*\.[a-z][a-z0-9_-]*$/', $permission)) {
                throw new \InvalidArgumentException('Permissions must use resource.action notation.');
            }
        }
    }

    public function allows(string $permission): bool
    {
        if (!preg_match('/^[a-z][a-z0-9_-]*\.[a-z][a-z0-9_-]*$/', $permission)) {
            return false;
        }
        return in_array($permission, $this->permissions, true)
            || in_array('*.*', $this->permissions, true)
            || in_array(explode('.', $permission, 2)[0] . '.*', $this->permissions, true);
    }
}