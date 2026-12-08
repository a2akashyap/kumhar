<?php

namespace Tests\Feature;

use App\Models\CommitteeMember;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CommitteeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('public');
        $user = new User(['name' => 'Admin', 'mobile' => '9400000001', 'email' => 'c@example.com', 'password' => 'password123']);
        $user->forceFill(['role_id' => Role::where('slug', 'super-admin')->value('id'), 'is_active' => true])->save();
        $this->actingAs($user);
    }

    private function payload(array $over = []): array
    {
        return array_merge(['name' => 'Shri Test', 'role' => 'Advisor', 'sort_order' => 20, 'is_active' => 1, 'show_contact' => 0], $over);
    }

    public function test_profile_fields_are_saved_and_contact_stays_private_by_default(): void
    {
        $this->post('/admin/content/committee', $this->payload([
            'mobile' => '+91 98765 43210', 'email' => 'test@example.com', 'profession' => 'Doctor', 'address' => 'Vijay Nagar', 'bio' => 'Serves.',
            'photo' => 'http://localhost/storage/uploads/media/2026/10/p.jpg',
        ]))->assertSessionHasNoErrors();

        $m = CommitteeMember::where('name', 'Shri Test')->firstOrFail();
        $this->assertSame('9876543210', $m->mobile);
        $this->assertStringContainsString('/storage/uploads/media/', $m->photo);

        $row = collect($this->getJson('/api/committee')->assertOk()->json('data'))->firstWhere('name', 'Shri Test');
        $this->assertNull($row['mobile']);
        $this->assertNull($row['email']);
        $this->assertSame('Doctor', $row['profession']);

        $this->put("/admin/content/committee/{$m->id}", $this->payload(['mobile' => '9876543210', 'email' => 'test@example.com', 'show_contact' => 1]))->assertSessionHasNoErrors();
        $row = collect($this->getJson('/api/committee')->json('data'))->firstWhere('name', 'Shri Test');
        $this->assertSame('9876543210', $row['mobile']);
        $this->assertSame('test@example.com', $row['email']);
    }

    public function test_validation_and_hidden_members(): void
    {
        $this->post('/admin/content/committee', $this->payload(['mobile' => '12345']))->assertSessionHasErrors('mobile');
        $this->post('/admin/content/committee', $this->payload(['email' => 'nope']))->assertSessionHasErrors('email');

        $this->post('/admin/content/committee', $this->payload(['is_active' => 0]))->assertSessionHasNoErrors();
        $this->assertNull(collect($this->getJson('/api/committee')->json('data'))->firstWhere('name', 'Shri Test'));
        $this->getJson('/api/committee')->assertJsonCount(8, 'data');
    }
}
