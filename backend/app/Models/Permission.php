<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Permission extends Model
{
    /**
     * Every permission the application checks, as slug => [name, group, description].
     * The seeder syncs this list into the permissions table.
     */
    public const CATALOG = [
        'admin.access' => ['Access admin panel', 'General', 'Sign in to the admin panel and see the dashboard.'],
        'users.view' => ['View users', 'Users', 'See user accounts and their details.'],
        'users.manage' => ['Manage users', 'Users', 'Create, edit, activate and deactivate member accounts.'],
        'members.manage' => ['Manage member directory', 'Website content', 'Edit families and verify new registrations.'],
        'events.manage' => ['Manage events', 'Website content', 'Events, registrations and the photo gallery.'],
        'businesses.manage' => ['Manage businesses', 'Website content', 'Business directory listings.'],
        'content.manage' => ['Manage content', 'Website content', 'Home slider, committee, announcements, news and areas.'],
        'pages.manage' => ['Manage pages', 'Website content', 'Page titles, headings and SEO descriptions.'],
        'media.manage' => ['Manage media library', 'Website content', 'Upload, edit and delete files in the media library.'],
        'messages.manage' => ['Manage messages', 'Inbox', 'Read and delete contact form submissions.'],
        'settings.manage' => ['Manage settings', 'Administration', 'Contact details, social links and site switches.'],
        'logs.view' => ['View activity log', 'Administration', 'See who changed what in the admin panel.'],
        'roles.manage' => ['Manage roles & permissions', 'Administration', 'Create roles and change their permissions.'],
    ];

    /** Permissions that only the Super Admin role holds; they can never be granted to another role. */
    public const SUPER_ADMIN_ONLY = ['roles.manage'];

    protected $fillable = ['slug', 'name', 'group', 'description'];

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }
}
