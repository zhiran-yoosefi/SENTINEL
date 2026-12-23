<?php

declare(strict_types=1);

namespace Sentinel\Domain;

final readonly class PermissionSet
{
    /** @param list<string> $permissions */
    public function __construct(private array $permissions)
    {
        foreach ($permissions as $permission) {
            if (! self::isValid($permission)) {
                throw new \InvalidArgumentException('Permissions must use resource.action notation; wildcards are supported.');
            }
        }
    }

    public function allows(string $permission): bool
    {
        if (! self::isValid($permission) || str_contains($permission, '*')) {
            return false;
        }

        $resource = explode('.', $permission, 2)[0];

        return in_array($permission, $this->permissions, true)
            || in_array('*.*', $this->permissions, true)
            || in_array(sprintf('%s.*', $resource), $this->permissions, true);
    }

    private static function isValid(string $permission): bool
    {
        if (preg_match('/^(?:\*|[a-z][a-z0-9_-]*)\.(?:\*|[a-z][a-z0-9_-]*)$/', $permission) !== 1) {
            return false;
        }

        [$resource, $action] = explode('.', $permission, 2);

        return $resource !== '*' || $action === '*';
    }
}
