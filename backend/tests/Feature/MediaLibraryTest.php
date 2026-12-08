<?php

namespace Tests\Feature;

use App\Models\HeroSlide;
use App\Models\Media;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MediaLibraryTest extends TestCase
{
    use RefreshDatabase;

    private int $mobile = 9300000000;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('public');
    }

    private function admin(string $role = 'super-admin'): User
    {
        $user = new User(['name' => 'Admin', 'mobile' => (string) ++$this->mobile, 'email' => "a{$this->mobile}@example.com", 'password' => 'password123']);
        $user->forceFill(['role_id' => Role::where('slug', $role)->value('id'), 'is_active' => true])->save();

        return $user;
    }

    private function upload(array $files)
    {
        return $this->post('/admin/media', ['files' => $files]);
    }

    public function test_upload_stores_files_with_metadata(): void
    {
        $this->actingAs($this->admin());

        $this->upload([
            UploadedFile::fake()->image('Garba Night.jpg', 800, 600),
            UploadedFile::fake()->create('Annual Report.pdf', 120, 'application/pdf'),
        ])->assertSessionHasNoErrors()->assertRedirect('/admin/media');

        $image = Media::where('type', 'image')->firstOrFail();
        $this->assertSame('Garba Night', $image->title);
        $this->assertSame([800, 600], [$image->width, $image->height]);
        $this->assertStringStartsWith('uploads/media/' . date('Y/m') . '/garba-night-', $image->path);
        Storage::disk('public')->assertExists($image->path);

        $pdf = Media::where('type', 'document')->firstOrFail();
        $this->assertSame('pdf', $pdf->extension);
        $this->assertDatabaseHas('activity_logs', ['action' => 'created', 'subject_type' => 'Media']);

        $this->postJson('/admin/media', ['files' => [UploadedFile::fake()->image('x.png')]])->assertCreated()->assertJsonPath('data.0.title', 'X');
    }

    public function test_dangerous_and_oversized_files_are_rejected(): void
    {
        $this->actingAs($this->admin());

        $this->upload([UploadedFile::fake()->create('shell.php', 5)])->assertSessionHasErrors('files.0');
        $this->upload([UploadedFile::fake()->create('page.html', 5, 'text/html')])->assertSessionHasErrors('files.0');
        $this->upload([UploadedFile::fake()->create('vector.svg', 5, 'image/svg+xml')])->assertSessionHasErrors('files.0');
        $this->upload([UploadedFile::fake()->create('big.pdf', Media::MAX_KB + 1, 'application/pdf')])->assertSessionHasErrors('files.0');
        $this->upload([])->assertSessionHasErrors('files');
        $this->assertSame(0, Media::count());
    }

    public function test_search_type_and_month_filters_and_views(): void
    {
        $this->actingAs($this->admin());
        $this->upload([UploadedFile::fake()->image('diwali-rangoli.jpg'), UploadedFile::fake()->create('minutes.pdf', 10, 'application/pdf')]);
        Media::where('type', 'document')->update(['created_at' => '2025-03-10 10:00:00']);

        $this->get('/admin/media')->assertOk()->assertSee('Diwali Rangoli')->assertSee('Minutes');
        $this->get('/admin/media?q=rangoli')->assertSee('Diwali Rangoli')->assertDontSee('Minutes');
        $this->get('/admin/media?type=document')->assertSee('Minutes')->assertDontSee('Diwali Rangoli');
        $this->get('/admin/media?month=2025-03')->assertSee('Minutes')->assertDontSee('Diwali Rangoli');
        $this->get('/admin/media?month=nonsense&type=bogus')->assertOk()->assertSee('Diwali Rangoli');
        $this->get('/admin/media?view=list')->assertOk()->assertSee('Copy URL');
        $this->get('/admin/media?q=zzz')->assertSee('No media found');
    }

    public function test_details_can_be_edited(): void
    {
        $this->actingAs($this->admin());
        $this->upload([UploadedFile::fake()->image('hall.jpg')]);
        $media = Media::firstOrFail();

        $this->get("/admin/media/{$media->id}")->assertOk()->assertSee('Alternative text')->assertSee('Not used on the website yet.');
        $this->put("/admin/media/{$media->id}", ['title' => 'Main hall', 'alt_text' => 'The dharamshala hall', 'caption' => 'Cap', 'description' => 'Long text'])
            ->assertRedirect("/admin/media/{$media->id}")->assertSessionHas('success');
        $this->assertSame('The dharamshala hall', $media->fresh()->alt_text);
        $this->put("/admin/media/{$media->id}", ['title' => ''])->assertSessionHasErrors('title');
    }

    public function test_delete_and_bulk_delete_remove_files(): void
    {
        $this->actingAs($this->admin());
        $this->upload([UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg'), UploadedFile::fake()->image('c.jpg')]);
        [$a, $b, $c] = Media::orderBy('id')->get()->all();

        $this->delete("/admin/media/{$a->id}")->assertRedirect('/admin/media');
        $this->assertModelMissing($a);
        Storage::disk('public')->assertMissing($a->path);

        $this->delete('/admin/media', ['ids' => [$b->id, $c->id]])->assertSessionHas('success');
        $this->assertSame(0, Media::count());
        Storage::disk('public')->assertMissing($b->path);
        $this->delete('/admin/media')->assertSessionHasErrors('ids');
    }

    public function test_picker_lists_only_images_and_library_files_survive_record_deletion(): void
    {
        $this->actingAs($this->admin());
        $this->upload([UploadedFile::fake()->image('banner.jpg'), UploadedFile::fake()->create('menu.pdf', 5, 'application/pdf')]);
        $image = Media::where('type', 'image')->firstOrFail();

        $this->getJson('/admin/media?picker=1')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.url', $image->url());

        $this->post('/admin/content/hero-slides', [
            'title' => 'Uses library photo', 'text' => 'x', 'sort_order' => 9, 'is_active' => 1, 'photo' => $image->url(),
        ])->assertSessionHasNoErrors();
        $slide = HeroSlide::where('title', 'Uses library photo')->firstOrFail();

        $this->get("/admin/media/{$image->id}")->assertSee('Uses library photo');

        $this->delete("/admin/content/hero-slides/{$slide->id}")->assertRedirect();
        Storage::disk('public')->assertExists($image->path);
    }

    public function test_access_requires_the_media_permission(): void
    {
        $this->get('/admin/media')->assertRedirect('/admin/login');

        $role = Role::create(['name' => 'Events only', 'slug' => 'events-only']);
        $role->permissions()->sync(\App\Models\Permission::whereIn('slug', ['admin.access', 'events.manage'])->pluck('id'));
        $this->actingAs($this->admin('events-only'));

        $this->get('/admin/media')->assertForbidden();
        $this->upload([UploadedFile::fake()->image('a.jpg')])->assertForbidden();
        $this->get('/admin/content/events/create')->assertOk()->assertDontSee('Choose from media library');
    }

    public function test_content_editors_can_use_the_library_and_the_picker_button(): void
    {
        $this->actingAs($this->admin('content-editor'));
        $this->get('/admin/media')->assertOk();
        $this->get('/admin/content/events/create')->assertSee('Choose from media library');
    }
}
