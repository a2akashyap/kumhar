<?php

namespace Tests\Feature;

use App\Admin\UserGuard;
use App\Models\ActivityLog;
use App\Models\ContactMessage;
use App\Models\Event;
use App\Models\Member;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    private int $mobile = 9100000000;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function makeUser(string $roleSlug, array $attributes = []): User
    {
        $user = new User(array_merge([
            'name' => ucfirst($roleSlug) . ' User', 'mobile' => (string) ++$this->mobile,
            'email' => $roleSlug . $this->mobile . '@example.com', 'password' => 'password123',
        ], $attributes));
        $user->forceFill(['role_id' => Role::where('slug', $roleSlug)->value('id'), 'is_active' => $attributes['is_active'] ?? true])->save();

        return $user;
    }

    private function roleWith(array $permissions, string $name = 'Custom'): Role
    {
        $role = Role::create(['name' => $name, 'slug' => \Illuminate\Support\Str::slug($name)]);
        $role->permissions()->sync(Permission::whereIn('slug', $permissions)->pluck('id'));

        return $role;
    }

    // ---- Authentication ------------------------------------------------------

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/users')->assertRedirect('/admin/login');
        $this->get('/admin/content/events')->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertOk()->assertSee('Sign in');
    }

    public function test_super_admin_can_sign_in_with_email_or_mobile_and_sign_out(): void
    {
        $admin = $this->makeUser('super-admin');

        $this->post('/admin/login', ['login' => $admin->email, 'password' => 'password123'])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($admin);
        $this->get('/admin')->assertOk()->assertSee('Families in directory');

        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->assertGuest();

        $this->post('/admin/login', ['login' => '+91 ' . $admin->mobile, 'password' => 'password123'])->assertRedirect('/admin');
        $this->assertDatabaseHas('activity_logs', ['action' => 'admin.login', 'user_id' => $admin->id]);
    }

    public function test_members_wrong_passwords_and_deactivated_admins_cannot_sign_in(): void
    {
        $member = $this->makeUser('member');
        $inactive = $this->makeUser('super-admin', ['is_active' => false]);
        $admin = $this->makeUser('super-admin');

        foreach ([[$member->email, 'password123'], [$inactive->email, 'password123'], [$admin->email, 'wrong-password']] as [$login, $password]) {
            $this->from('/admin/login')->post('/admin/login', compact('login', 'password'))
                ->assertRedirect('/admin/login')->assertSessionHasErrors('login');
            $this->assertGuest();
        }
        $this->assertSame(3, ActivityLog::where('action', 'admin.login_failed')->count());
    }

    public function test_login_is_rate_limited(): void
    {
        $admin = $this->makeUser('super-admin');
        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/login', ['login' => $admin->email, 'password' => 'nope']);
        }
        $this->post('/admin/login', ['login' => $admin->email, 'password' => 'password123'])->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_a_session_without_admin_access_is_signed_out(): void
    {
        $member = $this->makeUser('member');
        $this->actingAs($member)->get('/admin')->assertRedirect('/admin/login');
        $this->assertGuest();

        $admin = $this->makeUser('super-admin');
        $this->actingAs($admin)->get('/admin')->assertOk();
        $admin->forceFill(['is_active' => false])->save();
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_every_admin_page_renders_for_a_super_admin(): void
    {
        $admin = $this->makeUser('super-admin');
        $member = $this->makeUser('member');
        $message = ContactMessage::create(['name' => 'Visitor', 'topic' => 'Events', 'message' => 'Hi']);
        ActivityLog::record('created', 'Something', null, ['changed' => ['title']], $admin);
        $this->actingAs($admin);

        $urls = ['/admin', '/admin/account', '/admin/users', '/admin/users/create', "/admin/users/{$member->id}", "/admin/users/{$member->id}/edit",
            '/admin/roles', '/admin/roles/create', '/admin/roles/' . Role::member()->id . '/edit', '/admin/roles/' . Role::where('slug', 'content-editor')->value('id') . '/edit',
            '/admin/messages', "/admin/messages/{$message->id}", '/admin/settings', '/admin/activity'];
        foreach (\App\Admin\Resources::ALL as $r) {
            $id = $r::$model::query()->value('id');
            $urls[] = "/admin/content/{$r::$slug}";
            $urls[] = "/admin/content/{$r::$slug}/{$id}";
            $urls[] = "/admin/content/{$r::$slug}/{$id}/edit";
            if ($r::$creatable) {
                $urls[] = "/admin/content/{$r::$slug}/create";
            }
        }

        foreach ($urls as $url) {
            $this->get($url)->assertOk();
        }
    }

    // ---- Role-based access ---------------------------------------------------

    public function test_content_editor_is_limited_to_content_sections(): void
    {
        $editor = $this->makeUser('content-editor');
        $this->actingAs($editor);

        foreach (['/admin', '/admin/content/events', '/admin/content/members', '/admin/content/pages', '/admin/messages'] as $url) {
            $this->get($url)->assertOk();
        }
        foreach (['/admin/users', '/admin/users/create', '/admin/roles', '/admin/settings', '/admin/activity'] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->put('/admin/settings', ['site_name' => 'Hacked'])->assertForbidden();
        $this->post('/admin/roles', ['name' => 'Mine', 'permissions' => Permission::pluck('id')->all()])->assertForbidden();
        $this->get('/admin')->assertDontSee('Roles &amp; permissions', false);
    }

    public function test_role_without_a_section_permission_gets_403_for_it(): void
    {
        $role = $this->roleWith(['admin.access', 'events.manage'], 'Events only');
        $user = $this->makeUser($role->slug);

        $this->actingAs($user)->get('/admin/content/events')->assertOk();
        $this->get('/admin/content/businesses')->assertForbidden();
        $this->delete('/admin/content/businesses/1')->assertForbidden();
        $this->assertDatabaseHas('businesses', ['id' => 1]);
    }

    // ---- Content CRUD --------------------------------------------------------

    public function test_event_crud_with_validation_search_and_activity_log(): void
    {
        $this->actingAs($this->makeUser('super-admin'));

        $this->post('/admin/content/events', ['title' => '', 'category' => 'Party'])
            ->assertSessionHasErrors(['title', 'category', 'event_date', 'event_time', 'venue', 'description']);

        $this->post('/admin/content/events', [
            'title' => 'Ganesh Utsav', 'category' => 'Festival', 'event_date' => now()->addMonth()->toDateString(),
            'event_time' => '7:00 PM', 'venue' => 'Main Hall', 'description' => 'Aarti and prasad.', 'photo' => '1577083753695-e010191bacb5',
        ])->assertRedirect('/admin/content/events')->assertSessionHas('success');
        $event = Event::where('title', 'Ganesh Utsav')->firstOrFail();

        $this->get('/admin/content/events?q=ganesh')->assertOk()->assertSee('Ganesh Utsav')->assertDontSee('Holi Milan Samaroh');
        $this->get('/admin/content/events?when=past')->assertDontSee('Ganesh Utsav');
        $this->get("/admin/content/events/{$event->id}")->assertOk()->assertSee('Registrations (0)');

        $this->put("/admin/content/events/{$event->id}", array_merge($event->only(['title', 'category', 'event_time', 'venue', 'description', 'photo']), [
            'event_date' => $event->event_date->toDateString(), 'venue' => 'Courtyard',
        ]))->assertRedirect("/admin/content/events/{$event->id}");
        $this->assertSame('Courtyard', $event->fresh()->venue);
        $this->assertDatabaseHas('activity_logs', ['action' => 'updated', 'subject_type' => 'Event', 'subject_id' => $event->id]);

        $this->delete("/admin/content/events/{$event->id}")->assertRedirect('/admin/content/events');
        $this->assertModelMissing($event);
        $this->getJson('/api/events')->assertJsonMissing(['title' => 'Ganesh Utsav']);
    }

    public function test_photo_fields_use_the_media_library_instead_of_a_file_input(): void
    {
        Storage::fake('public');
        $this->actingAs($this->makeUser('super-admin'));

        $this->get('/admin/content/gallery/create')->assertOk()
            ->assertSee('Choose from media library')->assertSee('data-upload-url', false)
            ->assertDontSee('type="file"', false)->assertDontSee('Choose File');

        // A photo picked (or uploaded) in the library arrives as its URL.
        $this->post('/admin/media', ['files' => [UploadedFile::fake()->image('garba.jpg', 800, 600)]])->assertSessionHasNoErrors();
        $url = \App\Models\Media::firstOrFail()->url();
        $this->post('/admin/content/gallery', ['title' => 'Library photo', 'sort_order' => 1, 'photo' => $url])->assertSessionHasNoErrors();
        $this->assertSame($url, \App\Models\GalleryPhoto::where('title', 'Library photo')->value('photo'));
        $this->get('/admin/content/gallery/' . \App\Models\GalleryPhoto::where('title', 'Library photo')->value('id') . '/edit')->assertSee($url);

        // A direct file upload is no longer a way to set the photo.
        $this->post('/admin/content/gallery', ['title' => 'Direct', 'sort_order' => 1, 'photo_file' => UploadedFile::fake()->image('x.jpg')])
            ->assertSessionHasErrors('photo');
    }

    public function test_hero_slides_are_managed_from_the_admin_and_hidden_ones_are_not_served(): void
    {
        Storage::fake('public');
        $this->actingAs($this->makeUser('content-editor'));

        $this->post('/admin/content/hero-slides', [
            'title' => 'Navratri Garba', 'text' => 'Join us.', 'sort_order' => 0, 'is_active' => 1,
            'primary_label' => 'Details', 'primary_url' => '/events',
            'photo' => '1659352790654-058e9077a4f4',
        ])->assertSessionHasNoErrors();
        $slide = \App\Models\HeroSlide::where('title', 'Navratri Garba')->firstOrFail();
        $this->getJson('/api/hero-slides')->assertJsonCount(4, 'data')->assertJsonPath('data.0.primary.url', '/events');

        $this->post('/admin/content/hero-slides', [
            'title' => 'Bad link', 'text' => 'x', 'sort_order' => 1, 'photo' => 'abc', 'primary_label' => 'Go', 'primary_url' => 'javascript:alert(1)',
        ])->assertSessionHasErrors('primary_url');

        $this->post("/admin/content/hero-slides/{$slide->id}/toggle/is_active")->assertSessionHas('success');
        $this->getJson('/api/hero-slides')->assertJsonCount(3, 'data');
    }

    public function test_verifying_a_registration_publishes_it_in_the_directory(): void
    {
        $this->postJson('/api/register', ['name' => 'New Family', 'mobile' => '9876500000', 'password' => 'secret123', 'plan' => 'Family', 'agree' => true])->assertCreated();
        $member = Member::where('name', 'New Family')->firstOrFail();
        $this->getJson('/api/members?q=New Family')->assertJsonCount(0, 'data');

        $this->actingAs($this->makeUser('content-editor'));
        $this->get('/admin/content/members?status=pending')->assertSee('New Family');
        $this->post("/admin/content/members/{$member->id}/toggle/is_verified")->assertSessionHas('success');
        $this->post("/admin/content/members/{$member->id}/toggle/name")->assertNotFound();

        $this->getJson('/api/members?q=New Family')->assertJsonCount(1, 'data');
    }

    public function test_pages_can_be_edited_but_not_created_or_deleted(): void
    {
        $this->actingAs($this->makeUser('super-admin'));
        $page = \App\Models\Page::where('slug', 'about')->first();

        $this->get('/admin/content/pages/create')->assertNotFound();
        $this->delete("/admin/content/pages/{$page->id}")->assertNotFound();
        $this->put("/admin/content/pages/{$page->id}", [
            'meta_title' => 'About the samaj', 'meta_description' => 'Our story.', 'heading' => 'Our story', 'heading_hi' => '', 'intro' => 'Since 1950.',
        ])->assertSessionHasNoErrors();

        $this->getJson('/api/site')->assertJsonPath('pages.about.heading', 'Our story')->assertJsonPath('pages.about.meta_title', 'About the samaj');
    }

    // ---- Users ---------------------------------------------------------------

    public function test_super_admin_manages_users(): void
    {
        $admin = $this->makeUser('super-admin');
        $this->actingAs($admin);
        $editorRole = Role::where('slug', 'content-editor')->first();

        $this->post('/admin/users', ['name' => 'Asha', 'mobile' => '123', 'role_id' => $editorRole->id, 'password' => 'short'])
            ->assertSessionHasErrors(['mobile', 'email', 'password']);

        $this->post('/admin/users', [
            'name' => 'Asha Editor', 'mobile' => '9123456780', 'email' => 'asha@example.com', 'role_id' => $editorRole->id,
            'password' => 'editor123', 'password_confirmation' => 'editor123', 'is_active' => '1',
        ])->assertSessionHasNoErrors();
        $asha = User::where('email', 'asha@example.com')->firstOrFail();
        $this->assertTrue($asha->canAccessAdmin());

        $this->get('/admin/users?q=asha')->assertSee('Asha Editor');
        $this->get('/admin/users?role=content-editor&status=active')->assertSee('Asha Editor');

        $asha->createToken('web');
        $this->post("/admin/users/{$asha->id}/toggle-active")->assertSessionHas('success');
        $this->assertFalse($asha->fresh()->is_active);
        $this->assertSame(0, $asha->tokens()->count());
        $this->assertDatabaseHas('activity_logs', ['action' => 'user.deactivated', 'subject_id' => $asha->id]);
    }

    public function test_admins_cannot_edit_their_own_account_through_user_management(): void
    {
        $admin = $this->makeUser('super-admin');
        $this->actingAs($admin)->get("/admin/users/{$admin->id}/edit")->assertForbidden();
        $this->put("/admin/users/{$admin->id}", ['name' => 'X', 'mobile' => $admin->mobile, 'role_id' => Role::member()->id])->assertForbidden();
        $this->post("/admin/users/{$admin->id}/toggle-active")->assertForbidden();
        $this->assertTrue($admin->fresh()->isSuperAdmin());
    }

    public function test_the_last_super_admin_is_protected(): void
    {
        $first = $this->makeUser('super-admin');
        $second = $this->makeUser('super-admin');
        $this->assertFalse(UserGuard::isLastSuperAdmin($first));

        // With two Super Admins, one may deactivate the other...
        $this->actingAs($first)->post("/admin/users/{$second->id}/toggle-active")->assertSessionHas('success');
        $this->assertFalse($second->fresh()->is_active);
        // ...which leaves $first as the last one, who can never be demoted or deactivated.
        $this->assertTrue(UserGuard::isLastSuperAdmin($first->fresh()));
    }

    public function test_user_manager_without_super_admin_cannot_escalate(): void
    {
        $role = $this->roleWith(['admin.access', 'users.view', 'users.manage'], 'User Manager');
        $manager = $this->makeUser($role->slug);
        $admin = $this->makeUser('super-admin');
        $member = $this->makeUser('member');
        $this->actingAs($manager);

        // Can manage ordinary members...
        $this->get("/admin/users/{$member->id}/edit")->assertOk()->assertViewHas('roles', fn ($roles) => $roles->pluck('slug')->doesntContain('super-admin') && $roles->pluck('slug')->contains('member'));
        // ...but cannot hand out a role with admin access, to others or to itself.
        $this->put("/admin/users/{$member->id}", ['name' => $member->name, 'mobile' => $member->mobile, 'email' => $member->email, 'role_id' => Role::where('slug', 'super-admin')->value('id'), 'is_active' => '1'])
            ->assertSessionHasErrors('role_id');
        $this->put("/admin/users/{$member->id}", ['name' => $member->name, 'mobile' => $member->mobile, 'email' => $member->email, 'role_id' => $role->id, 'is_active' => '1'])
            ->assertSessionHasErrors('role_id');
        $this->post('/admin/users', ['name' => 'Sneaky', 'mobile' => '9988776655', 'email' => 's@example.com', 'role_id' => Role::where('slug', 'super-admin')->value('id'), 'password' => 'abc12345', 'password_confirmation' => 'abc12345'])
            ->assertSessionHasErrors('role_id');
        $this->put("/admin/users/{$manager->id}", ['name' => 'Me', 'mobile' => $manager->mobile, 'role_id' => Role::where('slug', 'super-admin')->value('id')])->assertForbidden();
        // ...and cannot touch admin panel users at all.
        $this->get("/admin/users/{$admin->id}/edit")->assertForbidden();
        $this->post("/admin/users/{$admin->id}/toggle-active")->assertForbidden();

        $this->assertFalse($member->fresh()->canAccessAdmin());
        $this->assertFalse($manager->fresh()->isSuperAdmin());
        $this->assertSame(0, User::where('email', 's@example.com')->count());
    }

    // ---- Roles ---------------------------------------------------------------

    public function test_roles_and_permissions_management(): void
    {
        $this->actingAs($this->makeUser('super-admin'));
        $grant = Permission::whereIn('slug', ['admin.access', 'messages.manage'])->pluck('id')->all();
        $rolesManage = Permission::where('slug', 'roles.manage')->value('id');

        $this->post('/admin/roles', ['name' => 'Office Staff', 'permissions' => array_merge($grant, [$rolesManage])])
            ->assertSessionHasErrors('permissions.2');
        $this->post('/admin/roles', ['name' => 'Office Staff', 'description' => 'Answers messages', 'permissions' => $grant])
            ->assertSessionHasNoErrors();
        $role = Role::where('name', 'Office Staff')->firstOrFail();
        $this->assertEqualsCanonicalizing(['admin.access', 'messages.manage'], $role->permissions->pluck('slug')->all());

        $staff = $this->makeUser($role->slug);
        $this->delete("/admin/roles/{$role->id}")->assertSessionHas('error');
        $this->assertModelExists($role);

        // Built-in roles: permissions cannot change, so Member can never gain admin access.
        $memberRole = Role::member();
        $this->put("/admin/roles/{$memberRole->id}", ['description' => 'Families', 'permissions' => $grant])->assertSessionHasNoErrors();
        $this->assertCount(0, $memberRole->fresh()->permissions);
        $this->delete("/admin/roles/{$memberRole->id}")->assertSessionHas('error');

        $this->flushSession()->actingAs($staff)->get('/admin/messages')->assertOk();
        $this->get('/admin/content/events')->assertForbidden();
    }

    // ---- Messages, settings, logs -------------------------------------------

    public function test_messages_are_marked_read_and_can_be_deleted(): void
    {
        $message = ContactMessage::create(['name' => 'Visitor', 'topic' => 'Events', 'message' => 'Hello there']);
        $this->actingAs($this->makeUser('super-admin'));

        $this->get('/admin/messages?status=unread')->assertSee('Visitor');
        $this->get("/admin/messages/{$message->id}")->assertOk()->assertSee('Hello there');
        $this->assertNotNull($message->fresh()->read_at);
        $this->get('/admin/messages?status=unread')->assertDontSee('Hello there');

        $this->delete("/admin/messages/{$message->id}")->assertRedirect('/admin/messages');
        $this->assertModelMissing($message);
    }

    public function test_settings_drive_the_website_and_its_switches(): void
    {
        $this->actingAs($this->makeUser('super-admin'));

        $this->put('/admin/settings', ['site_name' => '', 'email' => 'not-an-email'])->assertSessionHasErrors(['site_name', 'email', 'address', 'phone', 'map_query']);

        $values = Setting::values();
        $values['phone'] = '+91 98260 12345';
        $values['registrations_open'] = '0';
        $this->put('/admin/settings', $values)->assertSessionHas('success');

        $this->getJson('/api/site')->assertJsonPath('settings.phone', '+91 98260 12345')->assertJsonPath('settings.registrations_open', false);
        $this->postJson('/api/register', ['name' => 'Late', 'mobile' => '9876511111', 'password' => 'secret123', 'plan' => 'Family', 'agree' => true])->assertForbidden();
        $this->assertDatabaseHas('activity_logs', ['action' => 'settings.updated']);
    }

    public function test_activity_log_filters(): void
    {
        $admin = $this->makeUser('super-admin');
        ActivityLog::record('created', 'Added Event "Alpha"', null, [], $admin);
        ActivityLog::record('deleted', 'Deleted Event "Beta"', null, [], $admin);
        $this->actingAs($admin);

        $this->get('/admin/activity')->assertOk()->assertSee('Alpha')->assertSee('Beta');
        $this->get('/admin/activity?action=deleted')->assertSee('Beta')->assertDontSee('Alpha');
        $this->get('/admin/activity?q=alpha')->assertSee('Alpha')->assertDontSee('Beta');
        $this->get('/admin/activity?from=2026-02-01&to=2026-01-01')->assertSessionHasErrors('to');
    }

    // ---- Public API cannot be used to gain privileges -------------------------

    public function test_api_registration_ignores_role_and_status_fields(): void
    {
        $this->postJson('/api/register', [
            'name' => 'Sneaky', 'mobile' => '9876522222', 'password' => 'secret123', 'plan' => 'Family', 'agree' => true,
            'role_id' => Role::where('slug', 'super-admin')->value('id'), 'is_active' => true, 'role' => 'super-admin',
        ])->assertCreated();

        $user = User::where('mobile', '9876522222')->first();
        $this->assertSame('member', $user->role->slug);
        $this->assertFalse($user->canAccessAdmin());

        $token = $this->postJson('/api/login', ['mobile' => '9876522222', 'password' => 'secret123'])->json('token');
        $this->putJson('/api/me', ['name' => 'Sneaky', 'mobile' => '9876522222', 'visible' => true, 'role_id' => 1], ['Authorization' => "Bearer {$token}"])->assertOk();
        $this->assertSame('member', $user->fresh()->role->slug);
    }

    public function test_deactivated_members_lose_api_access(): void
    {
        $this->postJson('/api/register', ['name' => 'Fam', 'mobile' => '9876533333', 'password' => 'secret123', 'plan' => 'Family', 'agree' => true]);
        $user = User::where('mobile', '9876533333')->first();
        $token = $user->createToken('web')->plainTextToken;

        $user->forceFill(['is_active' => false])->save();
        $this->getJson('/api/me', ['Authorization' => "Bearer {$token}"])->assertForbidden();
        $this->postJson('/api/login', ['mobile' => '9876533333', 'password' => 'secret123'])->assertStatus(422)->assertJsonValidationErrors('mobile');
    }

    public function test_create_super_admin_command(): void
    {
        $this->artisan('admin:create', ['--name' => 'Prakash', '--mobile' => '9826000000', '--email' => 'prakash@example.com', '--password' => 'longpassword1'])
            ->assertSuccessful();
        $this->assertTrue(User::where('email', 'prakash@example.com')->first()->isSuperAdmin());

        $this->artisan('admin:create', ['--name' => 'X', '--mobile' => '1', '--email' => 'bad', '--password' => 'short'])->assertFailed();
    }
}
