<?php

namespace App\Admin;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Server-side rules that stop privilege escalation in user management:
 *  - nobody manages their own account here (own details live under "My account");
 *  - only a Super Admin can manage admin-panel users or hand out roles with admin access;
 *  - the last active Super Admin can never be demoted or deactivated.
 */
class UserGuard
{
    public static function canManage(User $actor, User $target): bool
    {
        if ($actor->is($target) || ! $actor->hasPermission('users.manage')) {
            return false;
        }

        return $actor->isSuperAdmin() || ! $target->canAccessAdmin();
    }

    /** Roles this actor may give to a user. */
    public static function assignableRoles(User $actor): Collection
    {
        $roles = Role::with('permissions')->orderBy('name')->get();

        return $actor->isSuperAdmin() ? $roles : $roles->reject(fn (Role $role) => $role->grantsAdminAccess())->values();
    }

    public static function isLastSuperAdmin(User $user): bool
    {
        return $user->isSuperAdmin() && $user->is_active
            && User::where('is_active', true)->whereHas('role', fn ($q) => $q->where('slug', Role::SUPER_ADMIN))->count() <= 1;
    }
}
