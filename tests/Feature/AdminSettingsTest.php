<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSettingsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::forceCreate([
            'name' => 'Admin',
            'email' => 'admin-' . uniqid() . '@example.com',
            'password' => 'password',
            'role' => 'admin',
        ]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('admin.settings.index'))
            ->assertRedirect(route('admin.login.show'));
    }

    public function test_non_admin_is_forbidden(): void
    {
        $this->actingAs(User::forceCreate([
            'name' => 'User',
            'email' => 'user-' . uniqid() . '@example.com',
            'password' => 'password',
            'role' => 'customer',
        ]))
            ->get(route('admin.settings.index'))
            ->assertForbidden();
    }

    public function test_settings_page_exposes_hero_management(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.settings.index'))
            ->assertOk()
            ->assertSee('Héros administrable')
            ->assertSee('Environnement')
            ->assertSee('Bannière d\'accueil', false);
    }

    public function test_hero_media_write_routes_exist_for_settings(): void
    {
        $this->assertTrue(\Illuminate\Support\Facades\Route::has('admin.hero-media.store'));
        $this->assertTrue(\Illuminate\Support\Facades\Route::has('admin.hero-media.activate'));
        $this->assertTrue(\Illuminate\Support\Facades\Route::has('admin.hero-media.rollback'));
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('admin.settings.store'));
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('admin.settings.update'));
    }
}
