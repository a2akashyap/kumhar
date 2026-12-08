<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Syncs the permission catalog and the built-in roles. Safe to run repeatedly. */
class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Permission::CATALOG as $slug => [$name, $group, $description]) {
            Permission::updateOrCreate(['slug' => $slug], compact('name', 'group', 'description'));
        }
        Permission::whereNotIn('slug', array_keys(Permission::CATALOG))->delete();

        $super = Role::firstOrNew(['slug' => Role::SUPER_ADMIN]);
        $super->fill(['name' => 'Super Admin', 'description' => 'Full access to every part of the admin panel.']);
        $super->is_system = true;
        $super->save();
        // Super Admin is granted everything in code; store the full list too so it reads correctly.
        $super->permissions()->sync(Permission::pluck('id'));

        $member = Role::firstOrNew(['slug' => Role::MEMBER]);
        $member->fill(['name' => 'Member', 'description' => 'Registered samaj family. Website access only, no admin panel.']);
        $member->is_system = true;
        $member->save();
        $member->permissions()->sync([]);

        // An example delegated role; the Super Admin can edit or delete it.
        $editor = Role::firstOrCreate(['slug' => 'content-editor'], [
            'name' => 'Content Editor',
            'description' => 'Keeps the website content up to date. Cannot manage users, roles or settings.',
        ]);
        if ($editor->wasRecentlyCreated) {
            $editor->permissions()->sync(Permission::whereIn('slug', [
                'admin.access', 'members.manage', 'events.manage', 'businesses.manage', 'content.manage', 'pages.manage', 'messages.manage', 'media.manage',
            ])->pluck('id'));
        }

        User::whereNull('role_id')->update(['role_id' => $member->id]);
    }
}
