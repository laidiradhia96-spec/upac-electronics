<?php

namespace Tests\Feature;

use App\Models\HeroMedia;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminHeroMediaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function admin(): User
    {
        return User::forceCreate([
            'name' => 'Admin',
            'email' => 'admin-'.uniqid().'@example.com',
            'password' => 'password',
            'role' => 'admin',
        ]);
    }

    private function customer(): User
    {
        return User::forceCreate([
            'name' => 'User',
            'email' => 'user-'.uniqid().'@example.com',
            'password' => 'password',
            'role' => 'customer',
        ]);
    }

    private function media(array $attributes = []): HeroMedia
    {
        $type = $attributes['type'] ?? 'image';
        $checksum = hash('sha256', Str::random(32));
        $extension = $type === 'video' ? 'mp4' : 'png';
        $path = 'hero-media/'.$checksum.'.'.$extension;
        Storage::disk('local')->put($path, 'hero-media-test');

        return HeroMedia::query()->create(array_merge([
            'type' => $type,
            'path' => $path,
            'original_name' => $type === 'video' ? 'hero.mp4' : 'hero.png',
            'alt' => 'Hero test',
            'mime_type' => $type === 'video' ? 'video/mp4' : 'image/png',
            'size_bytes' => 14,
            'checksum' => $checksum,
            'width' => $type === 'video' ? null : 1600,
            'height' => $type === 'video' ? null : 900,
            'is_active' => false,
            'is_previous' => false,
        ], $attributes));
    }

    public function test_guest_cannot_use_hero_media_routes(): void
    {
        $media = $this->media();

        $this->post(route('admin.hero-media.store'))->assertRedirect(route('admin.login.show'));
        $this->get(route('admin.hero-media.preview', $media))->assertRedirect(route('admin.login.show'));
        $this->post(route('admin.hero-media.activate', $media))->assertRedirect(route('admin.login.show'));
        $this->post(route('admin.hero-media.rollback'))->assertRedirect(route('admin.login.show'));
    }

    public function test_customer_cannot_use_hero_media_routes(): void
    {
        $media = $this->media();
        $this->actingAs($this->customer());

        $this->post(route('admin.hero-media.store'))->assertForbidden();
        $this->get(route('admin.hero-media.preview', $media))->assertForbidden();
        $this->post(route('admin.hero-media.activate', $media))->assertForbidden();
        $this->post(route('admin.hero-media.rollback'))->assertForbidden();
    }

    public function test_admin_can_upload_image_privately_without_activation(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.hero-media.store'), [
                'type' => 'image',
                'alt' => 'Visuel Hero',
                'media' => UploadedFile::fake()->image('hero.jpg', 1600, 900),
            ])
            ->assertRedirect(route('admin.settings.index'));

        $media = HeroMedia::query()->firstOrFail();

        $this->assertSame('image', $media->type);
        $this->assertSame('Visuel Hero', $media->alt);
        $this->assertFalse($media->is_active);
        $this->assertFalse($media->is_previous);
        $this->assertSame(1600, $media->width);
        $this->assertSame(900, $media->height);
        $this->assertStringStartsWith('hero-media/', $media->path);
        $this->assertTrue(Storage::disk('local')->exists($media->path));
        $this->assertFileDoesNotExist(public_path($media->path));
    }

    public function test_admin_can_upload_mp4_with_ftyp_signature(): void
    {
        $content = "\x00\x00\x00\x18ftypisom\x00\x00\x02\x00isomiso2avc1mp41\x00\x00\x00\x08free";

        $this->actingAs($this->admin())
            ->post(route('admin.hero-media.store'), [
                'type' => 'video',
                'media' => UploadedFile::fake()->createWithContent('hero.mp4', $content)->mimeType('video/mp4'),
            ])
            ->assertRedirect(route('admin.settings.index'));

        $media = HeroMedia::query()->firstOrFail();

        $this->assertSame('video', $media->type);
        $this->assertSame('video/mp4', $media->mime_type);
        $this->assertFalse($media->is_active);
        $this->assertTrue(Storage::disk('local')->exists($media->path));
    }

    public function test_invalid_image_and_fake_mp4_are_rejected(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.hero-media.store'), [
                'type' => 'image',
                'media' => UploadedFile::fake()->create('fake.txt', 10, 'text/plain'),
            ])
            ->assertSessionHasErrors('media');

        $this->actingAs($admin)
            ->post(route('admin.hero-media.store'), [
                'type' => 'video',
                'media' => UploadedFile::fake()->createWithContent('fake.mp4', 'not-an-mp4'),
            ])
            ->assertSessionHasErrors('media');

        $this->assertDatabaseCount('hero_media', 0);
    }

    public function test_oversized_image_is_rejected(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.hero-media.store'), [
                'type' => 'image',
                'media' => UploadedFile::fake()->image('huge.jpg', 1600, 900)->size(2049),
            ])
            ->assertSessionHasErrors('media');

        $this->assertDatabaseCount('hero_media', 0);
    }

    public function test_admin_preview_is_available_for_inactive_media(): void
    {
        $media = $this->media(['type' => 'video', 'mime_type' => 'video/mp4']);

        $this->actingAs($this->admin())
            ->get(route('admin.hero-media.preview', $media))
            ->assertOk()
            ->assertHeader('Content-Type', 'video/mp4')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Cache-Control', 'no-store, public');
    }

    public function test_activation_and_rollback_preserve_previous_media(): void
    {
        $first = $this->media(['original_name' => 'first.png']);
        $second = $this->media(['type' => 'video', 'mime_type' => 'video/mp4', 'original_name' => 'second.mp4']);
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.hero-media.activate', $first))->assertRedirect(route('admin.settings.index'));

        $this->assertDatabaseHas('hero_media', ['id' => $first->id, 'is_active' => 1, 'is_previous' => 0]);
        $this->assertTrue(Storage::disk('local')->exists($first->path));

        $this->actingAs($admin)->post(route('admin.hero-media.activate', $second))->assertRedirect(route('admin.settings.index'));

        $this->assertDatabaseHas('hero_media', ['id' => $second->id, 'is_active' => 1, 'is_previous' => 0]);
        $this->assertDatabaseHas('hero_media', ['id' => $first->id, 'is_active' => 0, 'is_previous' => 1]);

        $this->actingAs($admin)->post(route('admin.hero-media.rollback'))->assertRedirect(route('admin.settings.index'));

        $this->assertDatabaseHas('hero_media', ['id' => $first->id, 'is_active' => 1, 'is_previous' => 0]);
        $this->assertDatabaseHas('hero_media', ['id' => $second->id, 'is_active' => 0, 'is_previous' => 1]);
        $this->assertTrue(Storage::disk('local')->exists($first->path));
        $this->assertTrue(Storage::disk('local')->exists($second->path));
    }

    public function test_rollback_without_previous_deactivates_active_media(): void
    {
        $media = $this->media();
        $this->actingAs($this->admin())->post(route('admin.hero-media.activate', $media));

        $this->actingAs($this->admin())
            ->post(route('admin.hero-media.rollback'))
            ->assertRedirect(route('admin.settings.index'));

        $this->assertDatabaseHas('hero_media', ['id' => $media->id, 'is_active' => 0, 'is_previous' => 0]);
    }
}
