<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminProductImagesTest extends TestCase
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

    private function category(string $slug = 'cuisson'): Category
    {
        return Category::create([
            'name' => 'Cuisson',
            'slug' => $slug,
            'status' => 'active',
            'display_order' => 1,
        ]);
    }

    private function product(Category $category): Product
    {
        return Product::create([
            'category_id' => $category->id,
            'name' => 'Cuisinière professionnelle',
            'slug' => 'cuisiniere-'.uniqid(),
            'sku' => 'SKU-'.uniqid(),
            'stock' => 5,
            'status' => 'active',
        ]);
    }

    public function test_edit_multi_upload_adds_multiple_and_preserves_primary(): void
    {
        Storage::fake('public');

        $product = $this->product($this->category());

        $this->actingAs($this->admin())
            ->post(route('admin.products.images.store', $product), [
                'images' => [
                    UploadedFile::fake()->image('first.jpg', 800, 600),
                    UploadedFile::fake()->image('second.jpg', 700, 500),
                ],
                'alts' => ['Vue de face', 'Vue de profil'],
            ])
            ->assertRedirect();

        $images = $product->images()->orderBy('position')->get();
        $this->assertCount(2, $images);
        $this->assertTrue($images[0]->is_primary);
        $this->assertSame(0, $images[0]->position);
        $this->assertSame(1, $images[1]->position);
        $this->assertSame('Vue de face', $images[0]->alt);

        $this->actingAs($this->admin())
            ->post(route('admin.products.images.store', $product), [
                'images' => [UploadedFile::fake()->image('third.jpg', 600, 400)],
                'alts' => ['Vue de dessus'],
            ])
            ->assertRedirect();

        $all = $product->images()->orderBy('position')->get();
        $this->assertCount(3, $all);
        $this->assertSame([0, 1, 2], $all->pluck('position')->all());
        $this->assertTrue($all->firstWhere('position', 0)->is_primary);

        foreach ($all as $image) {
            Storage::disk('public')->assertExists($image->path);
        }
    }

    public function test_edit_multi_upload_with_invalid_member_persists_nothing(): void
    {
        Storage::fake('public');

        $product = $this->product($this->category());

        $this->actingAs($this->admin())
            ->post(route('admin.products.images.store', $product), [
                'images' => [
                    UploadedFile::fake()->image('valide.jpg', 300, 200),
                    UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf'),
                ],
                'alts' => ['Valide', 'Invalide'],
            ])
            ->assertSessionHasErrors();

        $this->assertDatabaseCount('product_images', 0);
        $this->assertSame([], Storage::disk('public')->allFiles("products/{$product->id}"));
    }

    public function test_edit_upload_rollback_cleans_stored_files_on_failure(): void
    {
        Storage::fake('public');

        $product = $this->product($this->category());

        $listener = function () {
            throw new \RuntimeException('boom');
        };

        Event::listen('eloquent.creating: App\Models\ProductImage', $listener);

        $this->actingAs($this->admin())
            ->post(route('admin.products.images.store', $product), [
                'images' => [
                    UploadedFile::fake()->image('a.jpg', 200, 100),
                    UploadedFile::fake()->image('b.jpg', 200, 100),
                ],
            ])
            ->assertRedirect();

        $this->assertSame(0, $product->images()->count());
        $this->assertSame([], Storage::disk('public')->allFiles("products/{$product->id}"));
    }

    public function test_move_image_is_noop_at_boundaries(): void
    {
        Storage::fake('public');

        $product = $this->product($this->category());

        foreach (['one.jpg', 'two.jpg'] as $i => $name) {
            $product->images()->create([
                'path' => "products/{$product->id}/{$name}",
                'alt' => null,
                'width' => 100,
                'height' => 100,
                'is_primary' => $i === 0,
                'position' => $i,
            ]);
        }

        $images = $product->images()->orderBy('position')->get();

        $this->actingAs($this->admin())
            ->post(route('admin.products.images.move', [$product, $images[0]]), ['direction' => 'up'])
            ->assertRedirect();
        $this->assertSame(0, $images[0]->refresh()->position);

        $this->actingAs($this->admin())
            ->post(route('admin.products.images.move', [$product, $images[1]]), ['direction' => 'down'])
            ->assertRedirect();

        $this->assertSame([0, 1], $product->images()->orderBy('position')->pluck('position')->all());
    }

    public function test_set_primary_switches_exclusively(): void
    {
        Storage::fake('public');

        $product = $this->product($this->category());

        $first = $product->images()->create(['path' => "products/{$product->id}/first.jpg", 'alt' => null, 'width' => 100, 'height' => 100, 'is_primary' => true, 'position' => 0]);
        $second = $product->images()->create(['path' => "products/{$product->id}/second.jpg", 'alt' => null, 'width' => 100, 'height' => 100, 'is_primary' => false, 'position' => 1]);

        $this->actingAs($this->admin())
            ->post(route('admin.products.images.primary', [$product, $second]))
            ->assertRedirect();

        $this->assertFalse($first->refresh()->is_primary);
        $this->assertTrue($second->refresh()->is_primary);
    }

    public function test_destroy_secondary_keeps_primary(): void
    {
        Storage::fake('public');

        $product = $this->product($this->category());

        $first = $product->images()->create(['path' => "products/{$product->id}/first.jpg", 'alt' => null, 'width' => 100, 'height' => 100, 'is_primary' => true, 'position' => 0]);
        $second = $product->images()->create(['path' => "products/{$product->id}/second.jpg", 'alt' => null, 'width' => 100, 'height' => 100, 'is_primary' => false, 'position' => 1]);

        Storage::disk('public')->put($second->path, 'x');

        $this->actingAs($this->admin())
            ->delete(route('admin.products.images.destroy', [$product, $second]))
            ->assertRedirect();

        $this->assertTrue($first->refresh()->is_primary);
        $this->assertDatabaseMissing('product_images', ['id' => $second->id]);
    }

    public function test_guest_is_redirected_on_image_routes(): void
    {
        $product = $this->product($this->category());

        $this->post(route('admin.products.images.store', $product))
            ->assertRedirect(route('admin.login.show'));
        $this->post(route('admin.products.images.move', [$product, 999]))
            ->assertRedirect(route('admin.login.show'));
        $this->post(route('admin.products.images.update', [$product, 999]))
            ->assertRedirect(route('admin.login.show'));
    }

    public function test_customer_is_forbidden_on_image_routes(): void
    {
        $product = $this->product($this->category());
        $image = $product->images()->create([
            'path' => 'products/'.$product->id.'/one.jpg',
            'alt' => null,
            'width' => 100,
            'height' => 100,
            'is_primary' => true,
            'position' => 0,
        ]);
        $customer = $this->customer();

        $this->actingAs($customer)->post(route('admin.products.images.store', $product))->assertForbidden();
        $this->actingAs($customer)->post(route('admin.products.images.move', [$product, $image]))->assertForbidden();
        $this->actingAs($customer)->post(route('admin.products.images.update', [$product, $image]))->assertForbidden();
        $this->actingAs($customer)->delete(route('admin.products.images.destroy', [$product, $image]))->assertForbidden();
    }

    public function test_create_product_with_images_stores_files_and_sets_primary(): void
    {
        Storage::fake('public');

        $category = $this->category();

        $response = $this->actingAs($this->admin())->post(route('admin.products.store'), [
            'category_id' => $category->id,
            'name' => 'Four professionnel',
            'slug' => '',
            'sku' => 'SKU-FOUR-001',
            'status' => 'active',
            'stock' => 3,
            'images' => [
                UploadedFile::fake()->image('face.jpg', 800, 600),
                UploadedFile::fake()->image('profil.jpg', 700, 500),
            ],
            'alts' => ['Vue de face', 'Vue de profil'],
        ]);

        $product = Product::firstWhere('sku', 'SKU-FOUR-001');

        $this->assertNotNull($product);
        $response->assertRedirect(route('admin.products.edit', $product));

        $images = $product->images()->orderBy('position')->get();
        $this->assertCount(2, $images);
        $this->assertTrue($images[0]->is_primary);
        $this->assertFalse($images[1]->is_primary);
        $this->assertSame('Vue de face', $images[0]->alt);
        $this->assertSame(0, $images[0]->position);
        $this->assertSame(1, $images[1]->position);

        foreach ($images as $image) {
            Storage::disk('public')->assertExists($image->path);
        }
    }

    public function test_create_product_with_invalid_image_persists_nothing(): void
    {
        Storage::fake('public');

        $category = $this->category();

        $response = $this->actingAs($this->admin())->post(route('admin.products.store'), [
            'category_id' => $category->id,
            'name' => 'Produit invalide',
            'sku' => 'SKU-INVALID-001',
            'status' => 'active',
            'stock' => 1,
            'images' => [UploadedFile::fake()->create('document.pdf', 100, 'application/pdf')],
            'alts' => ['Fichier non image'],
        ]);

        $response->assertSessionHasErrors();
        $this->assertDatabaseMissing('products', ['sku' => 'SKU-INVALID-001']);
        $this->assertDatabaseCount('product_images', 0);
    }

    public function test_create_product_without_images_still_works(): void
    {
        Storage::fake('public');

        $category = $this->category();

        $this->actingAs($this->admin())->post(route('admin.products.store'), [
            'category_id' => $category->id,
            'name' => 'Produit sans photo',
            'sku' => 'SKU-NOPHOTO-001',
            'status' => 'active',
            'stock' => 1,
        ])->assertRedirect();

        $product = Product::firstWhere('sku', 'SKU-NOPHOTO-001');
        $this->assertNotNull($product);
        $this->assertSame(0, $product->images()->count());
    }

    public function test_reorder_image_swaps_positions(): void
    {
        Storage::fake('public');

        $product = $this->product($this->category());

        foreach (['first.jpg', 'second.jpg', 'third.jpg'] as $index => $name) {
            $product->images()->create([
                'path' => 'products/'.$product->id.'/'.$name,
                'alt' => null,
                'width' => 100,
                'height' => 100,
                'is_primary' => $index === 0,
                'position' => $index,
            ]);
        }

        $third = $product->images()->where('position', 2)->first();

        $this->actingAs($this->admin())
            ->post(route('admin.products.images.move', [$product, $third]), ['direction' => 'up'])
            ->assertRedirect();

        $ordered = $product->images()->orderBy('position')->get();
        $this->assertSame('products/'.$product->id.'/third.jpg', $ordered[1]->path);
        $this->assertSame('second.jpg', basename($ordered[2]->path));
        $this->assertSame([0, 1, 2], $ordered->pluck('position')->all());
    }

    public function test_update_image_alt_persists(): void
    {
        Storage::fake('public');

        $product = $this->product($this->category());

        $image = $product->images()->create([
            'path' => 'products/'.$product->id.'/one.jpg',
            'alt' => null,
            'width' => 100,
            'height' => 100,
            'is_primary' => true,
            'position' => 0,
        ]);

        $this->actingAs($this->admin())
            ->post(route('admin.products.images.update', [$product, $image]), ['alt' => 'Photo principale'])
            ->assertRedirect();

        $this->assertSame('Photo principale', $image->refresh()->alt);
    }

    public function test_update_image_rejects_foreign_file(): void
    {
        Storage::fake('public');

        $product = $this->product($this->category());
        $other = $this->product(Category::create(['name' => 'Autre', 'slug' => 'autre', 'status' => 'active', 'display_order' => 2]));

        $otherImage = $other->images()->create([
            'path' => 'products/'.$other->id.'/one.jpg',
            'alt' => null,
            'width' => 100,
            'height' => 100,
            'is_primary' => true,
            'position' => 0,
        ]);

        $this->actingAs($this->admin())
            ->post(route('admin.products.images.update', [$product, $otherImage]), ['alt' => 'Tentative'])
            ->assertNotFound();
    }

    public function test_single_image_add_still_works_on_edit(): void
    {
        Storage::fake('public');

        $product = $this->product($this->category());

        $this->actingAs($this->admin())
            ->post(route('admin.products.images.store', $product), [
                'image' => UploadedFile::fake()->image('ajout.jpg', 400, 300),
                'alt' => 'Vue ajout',
            ])
            ->assertRedirect();

        $this->assertDatabaseCount('product_images', 1);
        $image = ProductImage::first();
        $this->assertTrue($image->is_primary);
        Storage::disk('public')->assertExists($image->path);
    }

    public function test_delete_image_removes_file_and_promotes_next(): void
    {
        Storage::fake('public');

        $product = $this->product($this->category());

        $first = $product->images()->create(['path' => 'products/'.$product->id.'/first.jpg', 'alt' => null, 'width' => 100, 'height' => 100, 'is_primary' => true, 'position' => 0]);
        $second = $product->images()->create(['path' => 'products/'.$product->id.'/second.jpg', 'alt' => null, 'width' => 100, 'height' => 100, 'is_primary' => false, 'position' => 1]);

        Storage::disk('public')->put($first->path, 'a');
        Storage::disk('public')->put($second->path, 'b');

        $this->actingAs($this->admin())
            ->delete(route('admin.products.images.destroy', [$product, $first]))
            ->assertRedirect();

        Storage::disk('public')->assertMissing('products/'.$product->id.'/first.jpg');
        $this->assertDatabaseMissing('product_images', ['id' => $first->id]);
        $this->assertTrue($second->refresh()->is_primary);
    }

    public function test_create_form_groups_categories_hierarchically(): void
    {
        $root = $this->category();
        Category::create([
            'name' => 'Fours',
            'slug' => 'fours',
            'parent_id' => $root->id,
            'status' => 'active',
            'display_order' => 1,
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.products.create'))
            ->assertOk()
            ->assertSee('optgroup', false)
            ->assertSee('Fours');
    }

    public function test_create_form_contains_media_section_and_preview_script(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.products.create'))
            ->assertOk()
            ->assertSee('Informations générales', false)
            ->assertSee('Médias', false)
            ->assertSee('image-preview', false);
    }
}
