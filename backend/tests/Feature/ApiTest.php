<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function registerFamily(array $overrides = []): \Illuminate\Testing\TestResponse
    {
        return $this->postJson('/api/register', array_merge([
            'name' => 'Test Family', 'mobile' => '+91 98765 43210', 'password' => 'secret123',
            'plan' => 'Family', 'area' => 'Palasia', 'family' => "Asha (wife)\nRiya (daughter)", 'agree' => true,
        ], $overrides));
    }

    public function test_public_content_endpoints(): void
    {
        $this->getJson('/api/areas')->assertOk()->assertJsonCount(8, 'data');
        $this->getJson('/api/committee')->assertOk()->assertJsonCount(8, 'data');
        $this->getJson('/api/hero-slides')->assertOk()->assertJsonCount(3, 'data')
            ->assertJsonStructure(['data' => [['id', 'greeting', 'title', 'text', 'primary' => ['url', 'label'], 'secondary', 'photo', 'alt']]]);
        $this->getJson('/api/gallery')->assertOk()->assertJsonCount(8, 'data');
        $this->getJson('/api/announcements')->assertOk()->assertJsonCount(3, 'data');
        $this->getJson('/api/news')->assertOk()->assertJsonCount(3, 'data');
        $this->getJson('/api/events')->assertOk()->assertJsonCount(7, 'data')
            ->assertJsonStructure(['data' => [['id', 'photo', 'title', 'date', 'time', 'venue', 'category', 'description']]]);
    }

    public function test_member_directory_filters(): void
    {
        $this->getJson('/api/members')->assertOk()->assertJsonCount(8, 'data')->assertJsonPath('meta.groups.Business', 2);
        $this->getJson('/api/members?q=kavita')->assertJsonCount(1, 'data')->assertJsonPath('data.0.area', 'Palasia');
        $this->getJson('/api/members?area=Malharganj')->assertJsonCount(1, 'data');
        $this->getJson('/api/members?group=Engineering')->assertJsonCount(2, 'data');
    }

    public function test_business_directory_filters(): void
    {
        $this->getJson('/api/businesses')->assertOk()->assertJsonCount(6, 'data')->assertJsonPath('meta.total', 6);
        $this->getJson('/api/businesses?q=namkeen')->assertJsonCount(1, 'data');
        $this->getJson('/api/businesses?category=Healthcare')->assertJsonCount(1, 'data')->assertJsonPath('data.0.verified', true);
    }

    public function test_contact_form_validates_and_stores(): void
    {
        $this->postJson('/api/contact', ['name' => '', 'mobile' => '123', 'topic' => 'Nope'])
            ->assertStatus(422)->assertJsonValidationErrors(['name', 'mobile', 'topic', 'message']);

        $this->postJson('/api/contact', ['name' => 'Visitor', 'topic' => 'Events', 'message' => 'Hello'])->assertCreated();
        $this->assertDatabaseHas('contact_messages', ['name' => 'Visitor', 'topic' => 'Events']);
    }

    public function test_registration_creates_unverified_member_hidden_from_directory(): void
    {
        $this->registerFamily()->assertCreated()
            ->assertJsonPath('user.mobile', '9876543210')
            ->assertJsonPath('user.verified', false)
            ->assertJsonStructure(['token']);

        $this->assertDatabaseHas('members', ['name' => 'Test Family', 'family_size' => 3, 'is_verified' => false]);
        $this->getJson('/api/members')->assertJsonCount(8, 'data');

        $this->artisan('member:verify', ['mobile' => '9876543210'])->assertSuccessful();
        $this->getJson('/api/members')->assertJsonCount(9, 'data');
    }

    public function test_registration_validation(): void
    {
        $this->postJson('/api/register', ['mobile' => '12345', 'plan' => 'x', 'password' => 'short'])
            ->assertStatus(422)->assertJsonValidationErrors(['name', 'mobile', 'plan', 'password', 'agree']);

        $this->registerFamily()->assertCreated();
        $this->registerFamily(['mobile' => '9876543210'])->assertStatus(422)->assertJsonValidationErrors(['mobile']);
    }

    public function test_login_profile_and_logout(): void
    {
        $this->registerFamily();

        $this->postJson('/api/login', ['mobile' => '9876543210', 'password' => 'wrong'])
            ->assertStatus(422)->assertJsonValidationErrors(['mobile']);

        $token = $this->postJson('/api/login', ['mobile' => '98765 43210', 'password' => 'secret123'])
            ->assertOk()->json('token');
        $auth = ['Authorization' => "Bearer {$token}"];

        $this->getJson('/api/me', $auth)->assertOk()->assertJsonPath('data.family', "Asha (wife)\nRiya (daughter)");
        $this->putJson('/api/me', ['name' => 'Renamed', 'mobile' => '9876543210', 'family' => 'Asha', 'visible' => false], $auth)
            ->assertOk()->assertJsonPath('data.name', 'Renamed')->assertJsonPath('data.visible', false);
        $this->assertDatabaseHas('members', ['name' => 'Renamed', 'family_size' => 2, 'is_visible' => false]);

        $this->postJson('/api/logout', [], $auth)->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 1); // the registration token remains, the login token is revoked
    }

    public function test_protected_routes_require_a_token(): void
    {
        $this->getJson('/api/me')->assertUnauthorized();
        $this->putJson('/api/me', [])->assertUnauthorized();
        $this->postJson('/api/events/1/register')->assertUnauthorized();
    }

    public function test_event_registration(): void
    {
        $user = User::create(['name' => 'A', 'mobile' => '9000000001', 'password' => 'secret123']);
        $auth = ['Authorization' => 'Bearer ' . $user->createToken('t')->plainTextToken];
        $upcoming = \App\Models\Event::where('event_date', '>=', today())->first();
        $past = \App\Models\Event::where('event_date', '<', today())->first();

        $this->postJson("/api/events/{$upcoming->id}/register", [], $auth)->assertCreated()->assertJsonPath('alreadyRegistered', false);
        $this->postJson("/api/events/{$upcoming->id}/register", [], $auth)->assertOk()->assertJsonPath('alreadyRegistered', true);
        $this->postJson("/api/events/{$past->id}/register", [], $auth)->assertStatus(422);
        $this->assertDatabaseCount('event_registrations', 1);
    }
}
