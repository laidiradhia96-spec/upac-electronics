<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCategoriesTest extends TestCase
{
    use RefreshDatabase;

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
            'name' => 'Customer',
            'email' => 'customer-'.uniqid().'@example.com',
            'password' => 'password',
            'role' => 'customer',
        ]);
    }

    private function root(string $name, string $slug): Category
    {
        return Category::create(['name' => $name, 'slug' => $slug, 'status' => 'active', 'display_order' => 1]);
    }

    private function child(string $name, string $slug, Category $parent): Category
    {
        return Category::create([
            'name' => $name,
            'slug' => $slug,
            'parent_id' => $parent->id,
            'status' => 'active',
            'display_order' => 1,
        ]);
    }

    private function product(Category $category): Product
    {
        return Product::create([
            'category_id' => $category->id,
            'name' => 'Produit lié',
            'slug' => 'produit-lie-'.uniqid(),
            'sku' => 'SKU-'.uniqid(),
            'stock' => 1,
            'status' => 'active',
        ]);
    }

    public function test_guest_is_redirected_and_customer_is_forbidden(): void
    {
        $category = $this->root('Cuisson', 'cuisson');

        $this->get(route('admin.categories.index'))->assertRedirect(route('admin.login.show'));
        $this->delete(route('admin.categories.destroy', $category))->assertRedirect(route('admin.login.show'));

        $customer = $this->customer();

        $this->actingAs($customer)->delete(route('admin.categories.destroy', $category))->assertForbidden();
        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_create_root_category_without_parent(): void
    {
        $this->actingAs($this->admin())->post(route('admin.categories.store'), [
            'name' => 'Cuisson',
            'slug' => '',
            'parent_id' => '',
            'display_order' => 1,
            'status' => 'active',
        ])->assertRedirect(route('admin.categories.index'));

        $this->assertDatabaseHas('categories', ['name' => 'Cuisson', 'parent_id' => null]);
    }

    public function test_create_subcategory_with_parent_preselected(): void
    {
        $parent = $this->root('Cuisson', 'cuisson');

        $this->actingAs($this->admin())->get(route('admin.categories.create', ['parent' => $parent->id]))
            ->assertOk()
            ->assertSee('value="'.$parent->id.'"', false);

        $this->actingAs($this->admin())->post(route('admin.categories.store'), [
            'name' => 'Fours',
            'slug' => '',
            'parent_id' => $parent->id,
            'display_order' => 1,
            'status' => 'active',
        ])->assertRedirect(route('admin.subcategories.index'));

        $this->assertDatabaseHas('categories', ['name' => 'Fours', 'parent_id' => $parent->id]);
    }

    public function test_non_root_parent_is_rejected(): void
    {
        $parent = $this->root('Cuisson', 'cuisson');
        $child = $this->child('Fours', 'fours', $parent);

        $this->actingAs($this->admin())->post(route('admin.categories.store'), [
            'name' => 'Satellites',
            'slug' => '',
            'parent_id' => $child->id,
            'display_order' => 1,
            'status' => 'active',
        ])->assertSessionHasErrors('parent_id');
    }

    public function test_cycle_is_rejected_when_claiming_a_descendant_as_parent(): void
    {
        $a = $this->root('A', 'a');
        $b = $this->child('B', 'b', $a);

        $this->actingAs($this->admin())->put(route('admin.categories.update', $a), [
            'name' => 'A',
            'slug' => 'a',
            'parent_id' => $b->id,
            'display_order' => 1,
            'status' => 'active',
        ])->assertSessionHasErrors('parent_id');
    }

    public function test_category_with_children_cannot_become_a_subcategory(): void
    {
        $a = $this->root('A', 'a');
        $c = $this->root('C', 'c');
        $this->child('B', 'b', $a);

        $this->actingAs($this->admin())->put(route('admin.categories.update', $a), [
            'name' => 'A',
            'slug' => 'a',
            'parent_id' => $c->id,
            'display_order' => 1,
            'status' => 'active',
        ])->assertSessionHasErrors('parent_id');
    }

    public function test_destroy_empty_root_soft_deletes(): void
    {
        $category = $this->root('Cuisson', 'cuisson');

        $this->actingAs($this->admin())->delete(route('admin.categories.destroy', $category))
            ->assertRedirect(route('admin.categories.index'));

        $this->assertSoftDeleted('categories', ['id' => $category->id]);
    }

    public function test_destroy_empty_subcategory_soft_deletes(): void
    {
        $parent = $this->root('Cuisson', 'cuisson');
        $child = $this->child('Fours', 'fours', $parent);

        $this->actingAs($this->admin())->delete(route('admin.categories.destroy', $child))
            ->assertRedirect(route('admin.subcategories.index'));

        $this->assertSoftDeleted('categories', ['id' => $child->id]);
    }

    public function test_destroy_blocked_when_products_are_linked(): void
    {
        $category = $this->root('Cuisson', 'cuisson');
        $this->product($category);

        $this->actingAs($this->admin())->delete(route('admin.categories.destroy', $category))
            ->assertSessionHasErrors('category');

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_destroy_blocked_when_children_are_linked(): void
    {
        $parent = $this->root('Cuisson', 'cuisson');
        $this->child('Fours', 'fours', $parent);

        $this->actingAs($this->admin())->delete(route('admin.categories.destroy', $parent))
            ->assertSessionHasErrors('category');

        $this->assertDatabaseHas('categories', ['id' => $parent->id]);
    }

    public function test_categories_index_lists_only_roots_and_subcategories_page_lists_children(): void
    {
        $root = $this->root('Cuisson', 'cuisson');
        $this->child('Fours', 'fours', $root);

        $this->actingAs($this->admin())
            ->get(route('admin.categories.index'))
            ->assertOk()
            ->assertSee('Cuisson')
            ->assertDontSee('Fours');

        $this->actingAs($this->admin())
            ->get(route('admin.subcategories.index'))
            ->assertOk()
            ->assertSee('Fours');
    }

    public function test_update_successfully_keeps_valid_root_assignment(): void
    {
        $parent = $this->root('Cuisson', 'cuisson');
        $child = $this->child('Fours', 'fours', $parent);

        $this->actingAs($this->admin())->put(route('admin.categories.update', $child), [
            'name' => 'Fours encastrables',
            'slug' => 'fours-encastrables',
            'parent_id' => $parent->id,
            'display_order' => 2,
            'status' => 'active',
        ])->assertRedirect(route('admin.subcategories.index'));

        $this->assertDatabaseHas('categories', [
            'id' => $child->id,
            'name' => 'Fours encastrables',
            'parent_id' => $parent->id,
        ]);
    }
}
