<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Roles and their permissions. "roles.manage" can never be granted to another role,
 * so in practice only Super Admins reach this controller.
 */
class RoleController extends Controller
{
    public function index(): View
    {
        Gate::authorize('roles.manage');

        return view('admin.roles.index', [
            'roles' => Role::withCount(['users', 'permissions'])->orderByDesc('is_system')->orderBy('name')->get(),
            'permissionTotal' => count(Permission::CATALOG),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('roles.manage');

        return view('admin.roles.form', ['role' => null, 'groups' => $this->permissionGroups()]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('roles.manage');

        $data = $this->validated($request, null);
        $role = Role::create(['name' => $data['name'], 'slug' => $this->uniqueSlug($data['name']), 'description' => $data['description'] ?? null]);
        $role->permissions()->sync($data['permissions'] ?? []);

        ActivityLog::record('role.created', "Created role {$role->name}", $role, ['permissions' => $role->permissions()->pluck('slug')->all()]);

        return redirect()->route('admin.roles.index')->with('success', "Role {$role->name} was created.");
    }

    public function edit(Role $role): View
    {
        Gate::authorize('roles.manage');

        return view('admin.roles.form', ['role' => $role->load('permissions'), 'groups' => $this->permissionGroups()]);
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        Gate::authorize('roles.manage');

        $data = $this->validated($request, $role);
        $before = $role->permissions()->pluck('slug')->all();

        if ($role->is_system) {
            // Built-in roles keep their name and permissions; only the description can change.
            $role->update(['description' => $data['description'] ?? null]);
        } else {
            $role->update(['name' => $data['name'], 'description' => $data['description'] ?? null]);
            $role->permissions()->sync($data['permissions'] ?? []);
        }

        $after = $role->permissions()->pluck('slug')->all();
        ActivityLog::record('role.updated', "Edited role {$role->name}", $role, array_filter([
            'granted' => array_values(array_diff($after, $before)),
            'revoked' => array_values(array_diff($before, $after)),
        ]));

        return redirect()->route('admin.roles.index')->with('success', "Role {$role->name} was updated.");
    }

    public function destroy(Role $role): RedirectResponse
    {
        Gate::authorize('roles.manage');

        if ($role->is_system) {
            return back()->with('error', "{$role->name} is a built-in role and cannot be deleted.");
        }
        if ($role->users()->exists()) {
            return back()->with('error', "{$role->name} still has users. Give them another role first.");
        }

        $role->delete();
        ActivityLog::record('role.deleted', "Deleted role {$role->name}", $role);

        return redirect()->route('admin.roles.index')->with('success', "Role {$role->name} was deleted.");
    }

    private function validated(Request $request, ?Role $role): array
    {
        $grantable = Permission::whereNotIn('slug', Permission::SUPER_ADMIN_ONLY)->pluck('id')->all();

        return $request->validate([
            'name' => [$role?->is_system ? 'nullable' : 'required', 'string', 'max:60', Rule::unique('roles', 'name')->ignore($role?->id)],
            'description' => ['nullable', 'string', 'max:255'],
            'permissions' => ['array'],
            'permissions.*' => ['integer', Rule::in($grantable)],
        ], ['permissions.*.in' => 'One of the selected permissions cannot be granted to this role.']);
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'role';
        $slug = $base;
        for ($i = 2; Role::where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }

    /** Grantable permissions grouped for the checkbox grid. */
    private function permissionGroups()
    {
        return Permission::whereNotIn('slug', Permission::SUPER_ADMIN_ONLY)->orderBy('id')->get()->groupBy('group');
    }
}
