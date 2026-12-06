<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicProductShowTest extends TestCase
{
    use RefreshDatabase;

    private function category(string $slug = 'cuisson', ?int $parentId = null): Category
    {
        return Category::create([
            'name' => $parentId === null ? 'Cuisson' : 'Fours',
            'slug' => $slug,
            'parent_id' => $parentId,
            'status' => 'active',
            'display_order' => 1,
        ]);
    }

    private function product(Category $category, string $status = 'active'): Product
    {
        return Product::create([
            'category_id' => $category->id,
            'name' => 'Cuisinière exemple',
            'slug' => 'cuisiniere-'.uniqid(),
            'sku' => 'SKU-'.uniqid(),
            'stock' => 5,
            'status' => $status,
            'published_at' => now(),
            'description' => 'Une description réelle.',
        ]);
    }

    private function attachImage(Product $product, string $name, bool $primary = false, int $position = 0): ProductImage
    {
        return $product->images()->create([
            'path' => "products/{$product->id}/{$name}",
            'alt' => 'Photo produit',
            'width' => 800,
            'height' => 600,
            'is_primary' => $primary,
            'position' => $position,
        ]);
    }

    public function test_public_fiche_returns_200_with_gallery_and_breadcrumb(): void
    {
        $category = $this->category();
        $product = $this->product($category);
        $this->attachImage($product, 'face.jpg', true, 0);
        $this->attachImage($product, 'profil.jpg', false, 1);

        $response = $this->get(route('catalog.show', $product->slug));

        $response->assertOk()
            ->assertSee('Accueil')
            ->assertSee(route('home'), false)
            ->assertSee(route('catalog.index'), false)
            ->assertSee($category->name)
            ->assertSee($product->name)
            ->assertSee('Réf. : '.$product->sku)
            ->assertSee('aria-pressed="true"', false)
            ->assertSee('gallery-thumb');
    }

    public function test_gallery_primary_image_button_is_pressed(): void
    {
        $category = $this->category();
        $product = $this->product($category);
        $this->attachImage($product, 'face.jpg', true, 0);
        $this->attachImage($product, 'profil.jpg', false, 1);

        $this->get(route('catalog.show', $product->slug))
            ->assertSee('aria-pressed="true"', false)
            ->assertSee('aria-pressed="false"', false);
    }

    public function test_fiche_without_images_shows_fallback_plate(): void
    {
        $category = $this->category();
        $product = $this->product($category);

        $this->get(route('catalog.show', $product->slug))
            ->assertOk()
            ->assertSee('plate', false);
    }

    public function test_fiche_without_brand_hides_brand_block(): void
    {
        $category = $this->category();
        $product = $this->product($category);

        $this->get(route('catalog.show', $product->slug))
            ->assertOk()
            ->assertDontSee('class="product-brand"', false);
    }

    public function test_fiche_with_brand_shows_brand_name_and_logo(): void
    {
        $brand = Brand::create(['name' => 'Arthur Martin', 'slug' => 'arthur-martin', 'status' => 'active', 'display_order' => 10]);
        $category = $this->category();
        $product = $this->product($category);
        $product->forceFill(['brand_id' => $brand->id])->save();

        $this->get(route('catalog.show', $product->slug))
            ->assertOk()
            ->assertSee('Arthur Martin');
    }

    public function test_subcategory_product_shows_full_breadcrumb(): void
    {
        $root = $this->category();
        $child = $this->category('fours', $root->id);
        $product = $this->product($child);

        $this->get(route('catalog.show', $product->slug))
            ->assertOk()
            ->assertSee($root->name)
            ->assertSee($child->name)
            ->assertSee('Cuisinière exemple');
    }

    public function test_archived_product_is_not_publicly_visible(): void
    {
        $category = $this->category();
        $product = $this->product($category, 'archived');

        $this->get(route('catalog.show', $product->slug))
            ->assertNotFound();
    }

    public function test_related_products_are_listed(): void
    {
        $category = $this->category();
        $product = $this->product($category);
        $related = Product::create([
            'category_id' => $category->id,
            'name' => 'Produit associé unique',
            'slug' => 'produit-associe-unique',
            'sku' => 'SKU-REL-001',
            'stock' => 3,
            'status' => 'active',
        ]);

        $this->get(route('catalog.show', $product->slug))
            ->assertOk()
            ->assertSee('Dans la même gamme')
            ->assertSee('Produit associé unique')
            ->assertSee('SKU-REL-001');
    }

    public function test_related_section_hidden_when_no_eligible_product(): void
    {
        $category = $this->category();
        $product = $this->product($category);

        $this->get(route('catalog.show', $product->slug))
            ->assertOk()
            ->assertDontSee('Dans la même gamme');
    }

    public function test_related_excludes_draft_and_archived_products(): void
    {
        $category = $this->category();
        $product = $this->product($category);

        Product::create([
            'category_id' => $category->id,
            'name' => 'Brouillon caché',
            'slug' => 'brouillon-cache',
            'sku' => 'SKU-DRAFT-001',
            'stock' => 1,
            'status' => 'draft',
        ]);

        Product::create([
            'category_id' => $category->id,
            'name' => 'Archivé caché',
            'slug' => 'archive-cache',
            'sku' => 'SKU-ARCH-001',
            'stock' => 1,
            'status' => 'archived',
        ]);

        $this->get(route('catalog.show', $product->slug))
            ->assertOk()
            ->assertDontSee('Brouillon caché')
            ->assertDontSee('Archivé caché');
    }

    public function test_related_prefers_same_subcategory_over_parent(): void
    {
        $parent = $this->category('chauffage');
        $sub = $this->category('chauffage-gaz', $parent->id);
        $sibling = $this->category('chauffage-electrique', $parent->id);

        $product = Product::create([
            'category_id' => $sub->id,
            'name' => 'Produit courant',
            'slug' => 'produit-courant',
            'sku' => 'SKU-CUR-001',
            'stock' => 1,
            'status' => 'active',
        ]);

        for ($i = 1; $i <= 4; $i++) {
            Product::create([
                'category_id' => $sub->id,
                'name' => "Sibling {$i}",
                'slug' => "sibling-{$i}",
                'sku' => "SKU-SIB-{$i}",
                'stock' => 1,
                'status' => 'active',
            ]);
        }

        Product::create([
            'category_id' => $sibling->id,
            'name' => 'Cousin du même rayon',
            'slug' => 'cousin-rayon',
            'sku' => 'SKU-COUSIN-001',
            'stock' => 1,
            'status' => 'active',
        ]);

        $response = $this->get(route('catalog.show', $product->slug));

        $response->assertOk()
            ->assertSee('Sibling 1')
            ->assertSee('Sibling 4')
            ->assertDontSee('Cousin du même rayon');
    }

    public function test_related_fills_from_parent_subtree_when_subcategory_insufficient(): void
    {
        $parent = $this->category('chauffage');
        $sub = $this->category('chauffage-gaz', $parent->id);
        $sibling = $this->category('chauffage-electrique', $parent->id);

        $product = Product::create([
            'category_id' => $sub->id,
            'name' => 'Produit courant',
            'slug' => 'produit-courant',
            'sku' => 'SKU-CUR-002',
            'stock' => 1,
            'status' => 'active',
        ]);

        Product::create([
            'category_id' => $sub->id,
            'name' => 'Hermano proche',
            'slug' => 'hermano-proche',
            'sku' => 'SKU-SUB-001',
            'stock' => 1,
            'status' => 'active',
        ]);

        Product::create([
            'category_id' => $sibling->id,
            'name' => 'Cousin du même rayon',
            'slug' => 'cousin-rayon',
            'sku' => 'SKU-COUSIN-002',
            'stock' => 1,
            'status' => 'active',
        ]);

        $this->get(route('catalog.show', $product->slug))
            ->assertOk()
            ->assertSee('Hermano proche')
            ->assertSee('Cousin du même rayon');
    }

    public function test_related_is_limited_to_four_products(): void
    {
        $category = $this->category();
        $product = $this->product($category);

        for ($i = 1; $i <= 6; $i++) {
            Product::create([
                'category_id' => $category->id,
                'name' => "Related {$i}",
                'slug' => "related-{$i}",
                'sku' => "SKU-REL-{$i}",
                'stock' => 1,
                'status' => 'active',
            ]);
        }

        $response = $this->get(route('catalog.show', $product->slug));
        $shown = substr_count($response->getContent(), 'product-card-body');

        $this->assertSame(4, $shown);
    }

    public function test_availability_is_rendered_without_any_price(): void
    {
        $category = $this->category();
        $product = $this->product($category);

        $this->get(route('catalog.show', $product->slug))
            ->assertOk()
            ->assertDontSee(number_format(45900, 2, ',', ' ').' DA')
            ->assertDontSee('Prix croissant')
            ->assertSee('En stock');
    }

    public function test_invisible_product_is_hidden_from_catalog_and_direct_page(): void
    {
        $category = $this->category();
        $product = $this->product($category);
        $product->forceFill(['is_visible' => false])->save();

        $this->get(route('catalog.show', $product->slug))->assertNotFound();
        $this->get(route('catalog.index'))->assertDontSee($product->name);
        $this->get(route('home'))->assertDontSee($product->name);
    }

    public function test_media_of_invisible_product_is_blocked(): void
    {
        $category = $this->category();
        $product = $this->product($category);
        $image = $this->attachImage($product, 'face.jpg', true);
        $product->forceFill(['is_visible' => false])->save();

        $this->get(route('media.show', $image))->assertNotFound();
    }

    public function test_expired_rupture_hides_product_from_public_surfaces(): void
    {
        $category = $this->category();
        $product = $this->product($category);
        $product->forceFill(['rupture_activated_at' => now()->subDays(16)])->save();

        $this->get(route('catalog.show', $product->slug))->assertNotFound();
        $this->get(route('catalog.index'))->assertDontSee($product->name);
    }

    public function test_home_best_sellers_include_manually_badged_product(): void
    {
        $category = $this->category();
        $product = $this->product($category);
        $product->forceFill(['manual_badges' => ['best_seller', 'stock_limited']])->save();

        $this->get(route('home'))
            ->assertOk()
            ->assertViewHas('bestSellers', fn ($items) => $items->contains(fn ($item) => $item->is($product)))
            ->assertViewHas('newest', fn ($items) => $items->contains(fn ($item) => $item->is($product)))
            ->assertViewHas('allProducts', fn ($items) => $items->contains(fn ($item) => $item->is($product)))
            ->assertSee($product->name)
            ->assertSee('Nouveau')
            ->assertSee('Meilleure vente')
            ->assertSee('Stock limité')
            ->assertDontSee("Les meilleures ventes seront affichées dès l'enregistrement des premières commandes.", false);
    }

    public function test_home_best_sellers_exclude_hidden_and_rupture_products(): void
    {
        $category = $this->category();
        $visible = $this->product($category);
        $visible->forceFill(['manual_badges' => ['best_seller']])->save();

        $hidden = Product::create([
            'category_id' => $category->id,
            'name' => 'Meilleure vente masquée',
            'slug' => 'meilleure-vente-masquee',
            'sku' => 'SKU-HIDDEN-001',
            'stock' => 5,
            'status' => 'active',
            'is_visible' => false,
            'published_at' => now(),
            'manual_badges' => ['best_seller'],
        ]);

        $rupture = Product::create([
            'category_id' => $category->id,
            'name' => 'Meilleure vente rupture active',
            'slug' => 'meilleure-vente-rupture-active',
            'sku' => 'SKU-RUPTURE-001',
            'stock' => 5,
            'status' => 'active',
            'published_at' => now(),
            'manual_badges' => ['rupture', 'best_seller'],
            'rupture_activated_at' => now(),
        ]);

        $expired = Product::create([
            'category_id' => $category->id,
            'name' => 'Meilleure vente rupture expirée',
            'slug' => 'meilleure-vente-expiree',
            'sku' => 'SKU-EXPIRED-001',
            'stock' => 5,
            'status' => 'active',
            'published_at' => now(),
            'manual_badges' => ['rupture', 'best_seller'],
            'rupture_activated_at' => now()->subDays(16),
        ]);

        $this->get(route('home'))
            ->assertViewHas('bestSellers', function ($items) use ($visible, $hidden, $rupture, $expired) {
                return $items->contains(fn ($item) => $item->is($visible))
                    && ! $items->contains(fn ($item) => $item->is($hidden))
                    && ! $items->contains(fn ($item) => $item->is($rupture))
                    && ! $items->contains(fn ($item) => $item->is($expired));
            });
    }

    public function test_home_keeps_empty_message_when_no_best_seller_badge(): void
    {
        $category = $this->category();
        $product = $this->product($category);

        $this->get(route('home'))
            ->assertOk()
            ->assertViewHas('bestSellers', fn ($items) => $items->isEmpty())
            ->assertSee("Les meilleures ventes seront affichées dès l'enregistrement des premières commandes.", false)
            ->assertSee($product->name);
    }
}
