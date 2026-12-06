<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSubcategoriesTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = new User();
        $user->forceFill([
            'name' => 'Admin',
            'email' => 'admin-' . uniqid() . '@example.com',
            'password' => 'password',
            'role' => 'admin',
        ])->save();

        return $user;
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get(route('admin.subcategories.index'));

        $response->assertRedirect(route('admin.login.show'));
    }

    public function test_non_admin_is_forbidden(): void
    {
        $user = User::forceCreate([
            'name' => 'User',
            'email' => 'user-' . uniqid() . '@example.com',
            'password' => 'password',
            'role' => 'customer',
        ]);

        $this->actingAs($user)
            ->get(route('admin.subcategories.index'))
            ->assertForbidden();
    }

    public function test_index_lists_only_children(): void
    {
        $parent = Category::create(['name' => 'Cuisson', 'slug' => 'cuisson', 'status' => 'active', 'display_order' => 1]);
        $child = Category::create(['name' => 'Fours', 'slug' => 'fours', 'parent_id' => $parent->id, 'status' => 'active', 'display_order' => 1]);

        $this->actingAs($this->admin())
            ->get(route('admin.subcategories.index'))
            ->assertOk()
            ->assertSee('Fours')
            ->assertSee(route('admin.categories.edit', $child), false)
            ->assertDontSee(route('admin.categories.edit', $parent), false);
    }

    public function test_create_preselects_parent_from_query(): void
    {
        $parent = Category::create(['name' => 'Lavage', 'slug' => 'lavage', 'status' => 'active', 'display_order' => 1]);

        $this->actingAs($this->admin())
            ->get(route('admin.categories.create', ['parent' => $parent->id]))
            ->assertOk()
            ->assertSee('option value="' . $parent->id . '" selected', false);
    }

    public function test_subcategory_create_form_shows_parent_and_title(): void
    {
        $parent = Category::create(['name' => 'Lavage', 'slug' => 'lavage', 'status' => 'active', 'display_order' => 1]);

        $this->actingAs($this->admin())
            ->get(route('admin.subcategories.create', ['parent' => $parent->id]))
            ->assertOk()
            ->assertSee('Nouvelle sous-catégorie de Lavage')
            ->assertSee('input type="hidden" name="parent_id" value="' . $parent->id . '"', false)
            ->assertSee('Créer la sous-catégorie');
    }

    public function test_subcategory_create_form_rejects_invalid_parent(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.subcategories.create', ['parent' => 999]))
            ->assertRedirect(route('admin.subcategories.index'))
            ->assertSessionHasErrors('parent');
    }

    public function test_subcategory_create_form_rejects_non_root_parent(): void
    {
        $root = Category::create(['name' => 'Lavage', 'slug' => 'lavage', 'status' => 'active', 'display_order' => 1]);
        $child = Category::create(['name' => 'Fours', 'slug' => 'fours', 'parent_id' => $root->id, 'status' => 'active', 'display_order' => 1]);

        $this->actingAs($this->admin())
            ->get(route('admin.subcategories.create', ['parent' => $child->id]))
            ->assertRedirect(route('admin.subcategories.index'))
            ->assertSessionHasErrors('parent');
    }

    public function test_index_groups_subcategories_under_their_parent(): void
    {
        $root = Category::create(['name' => 'Cuisson', 'slug' => 'cuisson', 'status' => 'active', 'display_order' => 1]);
        Category::create(['name' => 'Fours', 'slug' => 'fours', 'parent_id' => $root->id, 'status' => 'active', 'display_order' => 1]);

        $this->actingAs($this->admin())
            ->get(route('admin.subcategories.index'))
            ->assertOk()
            ->assertSee('Cuisson')
            ->assertSee('Fours')
            ->assertSee(route('admin.subcategories.create', ['parent' => $root->id]));
    }
}
