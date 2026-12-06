<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminProductDetailsTest extends TestCase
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

    private function category(): Category
    {
        return Category::create([
            'name' => 'Cuisson',
            'slug' => 'cuisson',
            'status' => 'active',
            'display_order' => 1,
        ]);
    }

    private function product(Category $category): Product
    {
        return Product::create([
            'category_id' => $category->id,
            'name' => 'Cuisinière exemple',
            'slug' => 'cuisiniere-'.uniqid(),
            'sku' => 'SKU-'.uniqid(),
            'stock' => 5,
            'status' => 'active',
            'published_at' => now()->subDays(60),
        ]);
    }

    public function test_create_product_with_specs_stores_ordered_rows(): void
    {
        $category = $this->category();

        $response = $this->actingAs($this->admin())->post(route('admin.products.store'), [
            'category_id' => $category->id,
            'name' => 'Four GN-5320R',
            'sku' => 'SKU-GN-5320R',
            'stock' => 12,
            'status' => 'active',
            'specs' => [
                ['label' => 'Capacité', 'value' => '32 L'],
                ['label' => 'Puissance', 'value' => '1420 W'],
            ],
        ]);

        $product = Product::firstWhere('sku', 'SKU-GN-5320R');

        $response->assertRedirect(route('admin.products.edit', $product));

        $specs = $product->specs()->orderBy('position')->get();
        $this->assertCount(2, $specs);
        $this->assertSame('Capacité', $specs[0]->label);
        $this->assertSame('32 L', $specs[0]->value);
        $this->assertSame(0, $specs[0]->position);
        $this->assertSame('Puissance', $specs[1]->label);
        $this->assertSame(1, $specs[1]->position);
    }

    public function test_incomplete_spec_row_is_rejected(): void
    {
        $category = $this->category();

        $this->actingAs($this->admin())->post(route('admin.products.store'), [
            'category_id' => $category->id,
            'name' => 'Produit incomplet',
            'sku' => 'SKU-INC-001',
            'stock' => 1,
            'status' => 'active',
            'specs' => [
                ['label' => 'Capacité', 'value' => ''],
            ],
        ])->assertSessionHasErrors('specs.0.label');

        $this->assertDatabaseMissing('products', ['sku' => 'SKU-INC-001']);
    }

    public function test_update_replaces_specs_with_new_set(): void
    {
        $category = $this->category();
        $product = $this->product($category);

        $product->specs()->createMany([
            ['label' => 'OldLabel', 'value' => 'OldValue', 'position' => 0],
        ]);

        $this->actingAs($this->admin())->put(route('admin.products.update', $product), [
            'category_id' => $category->id,
            'name' => $product->name,
            'slug' => $product->slug,
            'sku' => $product->sku,
            'stock' => $product->stock,
            'status' => $product->status,
            'specs' => [
                ['label' => 'Capacité', 'value' => '32 L'],
                ['label' => 'Tension', 'value' => '230 V'],
            ],
        ])->assertRedirect();

        $specs = $product->specs()->orderBy('position')->get();
        $this->assertCount(2, $specs);
        $this->assertSame('Capacité', $specs[0]->label);
        $this->assertSame('Tension', $specs[1]->label);
    }

    public function test_public_fiche_displays_registered_specs(): void
    {
        $category = $this->category();
        $product = $this->product($category);
        $product->specs()->create(['label' => 'Capacité', 'value' => '32 L', 'position' => 0]);
        $product->specs()->create(['label' => 'Puissance', 'value' => '1420 W', 'position' => 1]);

        $this->get(route('catalog.show', $product->slug))
            ->assertOk()
            ->assertSee('Caractéristiques techniques')
            ->assertSee('Capacité')
            ->assertSee('32 L')
            ->assertSee('Puissance')
            ->assertSee('1420 W');
    }

    public function test_public_fiche_hides_specs_section_when_empty(): void
    {
        $category = $this->category();
        $product = $this->product($category);

        $this->get(route('catalog.show', $product->slug))
            ->assertOk()
            ->assertDontSee('Caractéristiques techniques');
    }

    public function test_pdf_datasheet_upload_serving_and_replacement(): void
    {
        Storage::fake('public');

        $category = $this->category();
        $product = $this->product($category);

        $this->actingAs($this->admin())->put(route('admin.products.update', $product), [
            'category_id' => $category->id,
            'name' => $product->name,
            'slug' => $product->slug,
            'sku' => $product->sku,
            'stock' => $product->stock,
            'status' => $product->status,
            'datasheet' => UploadedFile::fake()->create('fiche.pdf', 1200, 'application/pdf'),
        ])->assertRedirect();

        $product->refresh();
        $oldPath = $product->datasheet_path;
        $this->assertStringStartsWith('datasheets/products/', (string) $oldPath);
        Storage::disk('public')->assertExists($oldPath);

        $this->get(route('media.datasheets.show', $product))->assertOk();

        $this->actingAs($this->admin())->put(route('admin.products.update', $product), [
            'category_id' => $category->id,
            'name' => $product->name,
            'slug' => $product->slug,
            'sku' => $product->sku,
            'stock' => $product->stock,
            'status' => $product->status,
            'datasheet' => UploadedFile::fake()->create('nouveau.pdf', 800, 'application/pdf'),
        ])->assertRedirect();

        $product->refresh();
        $this->assertNotSame($oldPath, $product->datasheet_path);
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($product->datasheet_path);
    }

    public function test_invalid_pdf_is_rejected(): void
    {
        Storage::fake('public');

        $category = $this->category();
        $product = $this->product($category);

        $this->actingAs($this->admin())->put(route('admin.products.update', $product), [
            'category_id' => $category->id,
            'name' => $product->name,
            'slug' => $product->slug,
            'sku' => $product->sku,
            'stock' => $product->stock,
            'status' => $product->status,
            'datasheet' => UploadedFile::fake()->create('malware.exe', 100, 'application/octet-stream'),
        ])->assertSessionHasErrors('datasheet');

        $this->assertDatabaseHas('products', ['sku' => $product->sku, 'datasheet_path' => null]);
    }

    public function test_datasheet_remove_checkbox_deletes_managed_file(): void
    {
        Storage::fake('public');

        $category = $this->category();
        $product = $this->product($category);

        $this->actingAs($this->admin())->put(route('admin.products.update', $product), [
            'category_id' => $category->id,
            'name' => $product->name,
            'slug' => $product->slug,
            'sku' => $product->sku,
            'stock' => $product->stock,
            'status' => $product->status,
            'datasheet' => UploadedFile::fake()->create('fiche.pdf', 1000, 'application/pdf'),
        ]);

        $product->refresh();
        $path = $product->datasheet_path;

        $this->actingAs($this->admin())->put(route('admin.products.update', $product), [
            'category_id' => $category->id,
            'name' => $product->name,
            'slug' => $product->slug,
            'sku' => $product->sku,
            'stock' => $product->stock,
            'status' => $product->status,
            'remove_datasheet' => '1',
        ])->assertRedirect();

        $product->refresh();
        $this->assertNull($product->datasheet_path);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_manual_badges_display_with_new_and_rupture_stays_exclusive(): void
    {
        Storage::fake('public');

        $category = $this->category();

        $limited = Product::create([
            'category_id' => $category->id,
            'name' => 'Produit stock limité',
            'slug' => 'produit-st-limite',
            'sku' => 'SKU-LIM-001',
            'stock' => 3,
            'status' => 'active',
            'published_at' => now(),
            'manual_badges' => ['stock_limited'],
        ]);

        $limitedPage = $this->get(route('catalog.show', $limited->slug))->assertOk();
        $limitedPage->assertSee('Stock limité')->assertSee('Nouveau');

        $limited->forceFill([
            'manual_badges' => ['rupture', 'stock_limited', 'best_seller'],
            'rupture_activated_at' => now(),
        ])->save();

        $rupturePage = $this->get(route('catalog.show', $limited->slug));
        $rupturePage->assertOk()
            ->assertSee('Rupture de stock')
            ->assertDontSee('Stock limité')
            ->assertDontSee('Meilleure vente')
            ->assertDontSee('Nouveau');
    }

    public function test_manual_best_seller_and_new_are_displayed_together(): void
    {
        $category = $this->category();
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Best seller prioritaire',
            'slug' => 'best-seller-prioritaire',
            'sku' => 'SKU-BS-001',
            'stock' => 5,
            'status' => 'active',
            'published_at' => now(),
            'manual_badges' => ['best_seller'],
        ]);

        $this->get(route('catalog.show', $product->slug))
            ->assertSee('Meilleure vente')
            ->assertSee('Nouveau');

        $this->get(route('catalog.index'))
            ->assertSee('Best seller prioritaire')
            ->assertSee('Meilleure vente')
            ->assertSee('Nouveau');

        $product->forceFill(['published_at' => now()->subDays(60)])->save();

        $this->get(route('catalog.show', $product->slug))
            ->assertSee('Meilleure vente')
            ->assertDontSee('Nouveau');

        $product->forceFill(['published_at' => now(), 'manual_badges' => []])->save();

        $this->get(route('catalog.show', $product->slug))
            ->assertSee('Nouveau')
            ->assertDontSee('Meilleure vente');

        $product->forceFill(['published_at' => now()->subDays(31)])->save();

        $this->get(route('catalog.show', $product->slug))
            ->assertDontSee('Nouveau')
            ->assertDontSee('Meilleure vente');
    }

    public function test_manual_rupture_sets_timestamp_and_hides_after_fifteen_days(): void
    {
        $category = $this->category();
        $product = $this->product($category);

        $this->actingAs($this->admin())->put(route('admin.products.update', $product), [
            'category_id' => $category->id,
            'name' => $product->name,
            'slug' => $product->slug,
            'sku' => $product->sku,
            'stock' => $product->stock,
            'status' => $product->status,
            'manual_badges' => ['rupture'],
        ])->assertRedirect();

        $product->refresh();
        $this->assertNotNull($product->rupture_activated_at);
        $this->get(route('catalog.show', $product->slug))
            ->assertOk()
            ->assertSee('Rupture de stock');

        $product->forceFill(['rupture_activated_at' => now()->subDays(16)])->save();

        $this->get(route('catalog.show', $product->slug))->assertNotFound();
        $this->get(route('catalog.index'))->assertDontSee($product->name);
        $this->get(route('catalog.index', ['q' => $product->name]))->assertSee('Aucun produit ne correspond');
    }

    public function test_reactivating_rupture_starts_a_new_fifteen_day_window(): void
    {
        $category = $this->category();
        $product = $this->product($category);
        $payload = [
            'category_id' => $category->id,
            'name' => $product->name,
            'slug' => $product->slug,
            'sku' => $product->sku,
            'stock' => $product->stock,
            'status' => $product->status,
        ];

        $this->actingAs($this->admin())->put(route('admin.products.update', $product), $payload + ['manual_badges' => ['rupture']])->assertRedirect();
        $firstActivation = $product->refresh()->rupture_activated_at;
        $this->assertNotNull($firstActivation);

        $this->actingAs($this->admin())->put(route('admin.products.update', $product), $payload + ['manual_badges' => ['']])->assertRedirect();
        $this->assertNull($product->refresh()->rupture_activated_at);

        $this->travel(2)->days();
        $this->actingAs($this->admin())->put(route('admin.products.update', $product), $payload + ['manual_badges' => ['rupture']])->assertRedirect();
        $secondActivation = $product->refresh()->rupture_activated_at;

        $this->assertNotNull($secondActivation);
        $this->assertTrue($secondActivation->greaterThan($firstActivation));
        $this->get(route('catalog.show', $product->slug))
            ->assertOk()
            ->assertSee('Rupture de stock')
            ->assertDontSee('Nouveau');
    }

    public function test_rupture_and_new_are_never_rendered_together(): void
    {
        $category = $this->category();
        $product = $this->product($category);
        $product->forceFill([
            'published_at' => now(),
            'manual_badges' => ['rupture', 'stock_limited', 'best_seller'],
            'rupture_activated_at' => now(),
        ])->save();

        $response = $this->get(route('catalog.show', $product->slug))->assertOk();

        $response->assertSee('Rupture de stock')
            ->assertDontSee('Nouveau')
            ->assertDontSee('Stock limité')
            ->assertDontSee('Meilleure vente');
        $this->assertSame(1, substr_count((string) $response->getContent(), 'Rupture de stock'));
    }

    public function test_zero_stock_without_manual_rupture_keeps_automatic_new_badge(): void
    {
        $category = $this->category();
        $product = $this->product($category);
        $product->forceFill(['stock' => 0, 'published_at' => now()])->save();

        $this->get(route('catalog.show', $product->slug))
            ->assertOk()
            ->assertSee('Nouveau')
            ->assertDontSee('Rupture de stock')
            ->assertSee('Stock épuisé');
    }

    public function test_manual_badges_are_saved_and_displayed_with_new(): void
    {
        $category = $this->category();
        $product = $this->product($category);
        $product->forceFill(['published_at' => now()])->save();

        $this->actingAs($this->admin())->put(route('admin.products.update', $product), [
            'category_id' => $category->id,
            'name' => $product->name,
            'slug' => $product->slug,
            'sku' => $product->sku,
            'stock' => $product->stock,
            'status' => $product->status,
            'is_visible' => 1,
            'manual_badges' => ['best_seller', 'stock_limited'],
        ])->assertRedirect();

        $product->refresh();
        $this->assertSame(['best_seller', 'stock_limited'], $product->manualBadges());

        $this->get(route('catalog.show', $product->slug))
            ->assertOk()
            ->assertSee('Nouveau')
            ->assertSee('Meilleure vente')
            ->assertSee('Stock limité');

        $this->get(route('catalog.index'))
            ->assertOk()
            ->assertSee($product->name)
            ->assertSee('Nouveau')
            ->assertSee('Meilleure vente')
            ->assertSee('Stock limité');
    }

    public function test_new_badge_expires_without_removing_manual_badges(): void
    {
        $category = $this->category();
        $product = $this->product($category);
        $product->forceFill([
            'published_at' => now()->subDays(31),
            'manual_badges' => ['best_seller', 'stock_limited'],
        ])->save();

        $this->get(route('catalog.show', $product->slug))
            ->assertOk()
            ->assertDontSee('Nouveau')
            ->assertSee('Meilleure vente')
            ->assertSee('Stock limité');

        $this->assertSame(['best_seller', 'stock_limited'], $product->refresh()->manualBadges());
    }

    public function test_manual_badges_update_keeps_hidden_product_hidden(): void
    {
        $category = $this->category();
        $product = $this->product($category);
        $product->hide();
        $product->save();

        $this->actingAs($this->admin())->put(route('admin.products.update', $product), [
            'category_id' => $category->id,
            'name' => $product->name,
            'slug' => $product->slug,
            'sku' => $product->sku,
            'stock' => $product->stock,
            'status' => $product->status,
            'is_visible' => 0,
            'manual_badges' => ['best_seller'],
        ])->assertRedirect();

        $this->assertFalse($product->refresh()->is_visible);
        $this->get(route('catalog.show', $product->slug))->assertNotFound();
        $this->get(route('catalog.index'))->assertDontSee($product->name);
        $this->get(route('home'))
            ->assertOk()
            ->assertViewHas('bestSellers', fn ($items) => ! $items->contains(fn ($item) => $item->is($product)));
    }

    public function test_visibility_toggle_hides_and_unhides_product(): void
    {
        $category = $this->category();
        $product = $this->product($category);

        $this->actingAs($this->admin())->post(route('admin.products.visibility', $product))->assertRedirect();
        $this->assertFalse($product->refresh()->is_visible);
        $this->get(route('catalog.show', $product->slug))->assertNotFound();

        $this->actingAs($this->admin())->post(route('admin.products.visibility', $product))->assertRedirect();
        $this->assertTrue($product->refresh()->is_visible);
        $this->get(route('catalog.show', $product->slug))->assertOk();
    }

    public function test_soft_delete_preserves_specs_and_removes_public_page(): void
    {
        $category = $this->category();
        $product = $this->product($category);
        $product->specs()->create(['label' => 'Capacité', 'value' => '32 L', 'position' => 0]);

        $this->actingAs($this->admin())->delete(route('admin.products.destroy', $product))->assertRedirect(route('admin.products.index'));

        $this->assertSoftDeleted('products', ['id' => $product->id]);
        $this->assertSame(1, Product::withTrashed()->findOrFail($product->id)->specs()->count());
        $this->get(route('catalog.show', $product->slug))->assertNotFound();
    }

    public function test_admin_form_has_no_price_fields(): void
    {
        $category = $this->category();
        $product = $this->product($category);

        $this->actingAs($this->admin())->get(route('admin.products.edit', $product))
            ->assertOk()
            ->assertDontSee('Prix (DZD)')
            ->assertDontSee('Prix barré')
            ->assertSee('Visible dans le catalogue')
            ->assertSee('type="checkbox" name="manual_badges[]" value="best_seller"', false)
            ->assertSee('15 jours');
    }

    public function test_public_fiche_hides_datasheet_button_when_none(): void
    {
        $category = $this->category();
        $product = $this->product($category);

        $this->get(route('catalog.show', $product->slug))
            ->assertOk()
            ->assertDontSee('Fiche technique');
    }

    public function test_public_fiche_displays_datasheet_button_when_set(): void
    {
        Storage::fake('public');

        $category = $this->category();
        $product = $this->product($category);

        $this->actingAs($this->admin())->put(route('admin.products.update', $product), [
            'category_id' => $category->id,
            'name' => $product->name,
            'slug' => $product->slug,
            'sku' => $product->sku,
            'stock' => $product->stock,
            'status' => $product->status,
            'datasheet' => UploadedFile::fake()->create('fiche.pdf', 500, 'application/pdf'),
        ]);

        $this->get(route('catalog.show', $product->slug))
            ->assertOk()
            ->assertSee('Fiche technique');
    }

    public function test_slug_is_normalized_from_accentual_input(): void
    {
        $category = $this->category();

        $this->actingAs($this->admin())->post(route('admin.products.store'), [
            'category_id' => $category->id,
            'name' => 'Chauffage à gaz naturel',
            'slug' => 'Chauffage à gaz naturel',
            'sku' => 'GN145-A-NG',
            'status' => 'draft',
            'stock' => 1,
        ])->assertRedirect();

        $product = Product::firstWhere('sku', 'GN145-A-NG');

        $this->assertSame('chauffage-a-gaz-naturel', $product->slug);
        $this->assertSame('GN145-A-NG', $product->sku);
    }

    public function test_oversize_image_reports_explicit_message(): void
    {
        Storage::fake('public');

        $category = $this->category();

        $this->actingAs($this->admin())->post(route('admin.products.store'), [
            'category_id' => $category->id,
            'name' => 'Image trop lourde',
            'sku' => 'SKU-BIG-001',
            'status' => 'draft',
            'stock' => 1,
            'images' => [UploadedFile::fake()->image('big.jpg', 200, 100)->size(3 * 1024)],
        ])->assertSessionHasErrors('images.0');
    }

    public function test_old_product_without_new_fields_renders(): void
    {
        Storage::fake('public');

        $category = $this->category();
        $product = $this->product($category);

        $this->get(route('catalog.show', $product->slug))
            ->assertOk()
            ->assertSee($product->name)
            ->assertSee('Cuisson');
    }
}
