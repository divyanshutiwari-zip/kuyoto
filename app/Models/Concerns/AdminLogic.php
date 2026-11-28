<?php

namespace App\Models\Concerns;

use Spatie\Permission\Exceptions\PermissionDoesNotExist;

trait AdminLogic
{
    /** Superadmin bypasses; staff need explicit `module.action`. */
    public function allows(string $permission): bool
    {
        if ($this->is_super) {
            return true;
        }
        try {
            return $this->hasPermissionTo($permission, 'admin');
        } catch (PermissionDoesNotExist) {
            return false;
        }
    }

    public function permissionList(): array
    {
        return $this->is_super ? ['*'] : $this->getAllPermissions()->pluck('name')->all();
    }
}
