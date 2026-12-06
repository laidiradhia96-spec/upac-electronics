<?php

namespace Tests\Feature;

use App\Models\HeroMedia;
use App\Services\HeroMediaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class HeroMediaDisplayTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function media(array $attributes = []): HeroMedia
    {
        $type = $attributes['type'] ?? 'image';
        $checksum = hash('sha256', Str::random(32));
        $extension = $type === 'video' ? 'mp4' : 'png';
        $path = 'hero-media/'.$checksum.'.'.$extension;
        Storage::disk('local')->put($path, str_repeat('x', 64));

        return HeroMedia::query()->create(array_merge([
            'type' => $type,
            'path' => $path,
            'original_name' => $type === 'video' ? 'hero.mp4' : 'hero.png',
            'alt' => 'Hero test',
            'mime_type' => $type === 'video' ? 'video/mp4' : 'image/png',
            'size_bytes' => 64,
            'checksum' => $checksum,
            'width' => $type === 'video' ? null : 1600,
            'height' => $type === 'video' ? null : 900,
            'is_active' => false,
            'is_previous' => false,
        ], $attributes));
    }

    public function test_home_falls_back_to_config_without_active_admin_media(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('media/hero/hero 1.mp4', false)
            ->assertSee('hero-slider has-video', false)
            ->assertSee('<video class="hero-media" autoplay muted loop playsinline preload="metadata" data-hero-video', false)
            ->assertDontSee('class="hero-carousel"', false)
            ->assertDontSee('class="hero-slide-state"', false)
            ->assertDontSee('class="hero-arrow', false)
            ->assertDontSee('class="hero-dot"', false)
            ->assertSee('page-head--overlay', false);
    }

    public function test_home_uses_active_admin_image(): void
    {
        $media = $this->media();
        app(HeroMediaService::class)->activate($media);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('<img class="hero-media"', false)
            ->assertSee(route('media.hero.show', $media), false)
            ->assertDontSee('page-head--overlay', false);
    }

    public function test_home_uses_active_admin_video_without_controls(): void
    {
        $media = $this->media(['type' => 'video', 'mime_type' => 'video/mp4']);
        app(HeroMediaService::class)->activate($media);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('<video class="hero-media" autoplay muted loop playsinline preload="metadata"', false)
            ->assertSee(route('media.hero.show', $media), false)
            ->assertSee('page-head--overlay', false);
    }

    public function test_public_media_route_is_active_only_and_supports_range(): void
    {
        $media = $this->media(['type' => 'video', 'mime_type' => 'video/mp4']);

        $this->get(route('media.hero.show', $media))->assertNotFound();

        $media->update(['is_active' => true]);

        $this->get(route('media.hero.show', $media))
            ->assertOk()
            ->assertHeader('Content-Type', 'video/mp4')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Cache-Control', 'max-age=86400, public');

        $request = Request::create(route('media.hero.show', $media), 'GET', [], [], [], [
            'HTTP_RANGE' => 'bytes=0-15',
        ]);
        $response = app(HeroMediaService::class)->response($media);
        $response->prepare($request);

        $this->assertSame(206, $response->getStatusCode());
        $this->assertSame('bytes', $response->headers->get('Accept-Ranges'));
        $this->assertStringStartsWith('bytes 0-15/', (string) $response->headers->get('Content-Range'));
    }
}
