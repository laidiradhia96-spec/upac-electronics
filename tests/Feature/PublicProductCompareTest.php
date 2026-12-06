<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class PublicProductCompareTest extends TestCase
{
    use RefreshDatabase;

    private function category(string $slug, ?int $parentId = null, string $name = 'Rayon'): Category
    {
        return Category::create([
            'name' => $name,
            'slug' => $slug,
            'parent_id' => $parentId,
            'status' => 'active',
            'display_order' => 1,
        ]);
    }

    private function product(Category $category, string $slug, array $overrides = []): Product
    {
        return Product::create(array_merge([
            'category_id' => $category->id,
            'name' => $this->nameFor($slug),
            'slug' => $slug,
            'sku' => 'SKU-'.strtoupper($slug),
            'stock' => 5,
            'status' => 'active',
            'is_visible' => true,
            'published_at' => now(),
        ], $overrides));
    }

    private function spec(Product $product, string $label, string $value, int $position = 0): void
    {
        $product->specs()->create([
            'label' => $label,
            'value' => $value,
            'position' => $position,
        ]);
    }

    private function nameFor(string $slug): string
    {
        return ucfirst(str_replace('-', ' ', $slug));
    }

    private function compare(array $slugs): TestResponse
    {
        return $this->get(route('compare.index', ['produits' => $slugs]));
    }

    public function test_empty_selection_shows_message_and_catalog_link(): void
    {
        $this->get(route('compare.index'))
            ->assertOk()
            ->assertSee('Aucun produit à comparer')
            ->assertSee('Retour au catalogue')
            ->assertDontSee('Prix');
    }

    public function test_compare_buttons_are_exposed_on_catalog_and_product_page(): void
    {
        $category = $this->category('chauffage', null, 'Chauffage');
        $product = $this->product($category, 'produit-un');

        $this->get(route('catalog.index'))
            ->assertOk()
            ->assertSee('data-compare-slug="produit-un"', false)
            ->assertSee('js/compare.js', false);

        $this->get(route('catalog.show', $product->slug))
            ->assertOk()
            ->assertSee('data-compare-slug="produit-un"', false)
            ->assertSee('js/compare.js', false);
    }

    public function test_compare_page_accepts_two_three_and_four_products(): void
    {
        $category = $this->category('chauffage', null, 'Chauffage');
        $slugs = [];

        foreach (['produit-un', 'produit-deux', 'produit-trois', 'produit-quatre'] as $slug) {
            $slugs[] = $this->product($category, $slug)->slug;
        }

        foreach ([2, 3, 4] as $count) {
            $selection = array_slice($slugs, 0, $count);

            $this->compare($selection)
                ->assertOk()
                ->assertViewHas('compatible', true)
                ->assertViewHas('products', fn ($items) => $items->pluck('slug')->all() === $selection)
                ->assertSee($this->nameFor($selection[0]))
                ->assertSee($this->nameFor($selection[$count - 1]));
        }
    }

    public function test_fifth_product_and_duplicates_are_ignored(): void
    {
        $category = $this->category('chauffage', null, 'Chauffage');
        $slugs = [];

        foreach (['produit-un', 'produit-deux', 'produit-trois', 'produit-quatre', 'produit-cinq'] as $slug) {
            $slugs[] = $this->product($category, $slug)->slug;
        }

        $this->compare([...$slugs, $slugs[0]])
            ->assertOk()
            ->assertViewHas('products', fn ($items) => $items->pluck('slug')->all() === array_slice($slugs, 0, 4))
            ->assertDontSee($this->nameFor('produit-cinq'));
    }

    public function test_compare_page_offer_individual_and_global_removal(): void
    {
        $category = $this->category('chauffage', null, 'Chauffage');
        $first = $this->product($category, 'produit-un');
        $second = $this->product($category, 'produit-deux');

        $this->compare([$first->slug, $second->slug])
            ->assertOk()
            ->assertSee('data-compare-remove="produit-un"', false)
            ->assertSee('data-compare-remove="produit-deux"', false)
            ->assertSee('Retirer de la comparaison')
            ->assertSee(route('compare.index', ['produits' => [$second->slug]]), false)
            ->assertSee(route('compare.index', ['vider' => 1]), false);
    }

    public function test_real_specs_and_differences_control_are_rendered(): void
    {
        $category = $this->category('chauffage', null, 'Chauffage');
        $first = $this->product($category, 'chauffage-un');
        $second = $this->product($category, 'chauffage-deux');

        $this->spec($first, 'Puissance du gaz', '12 kW', 0);
        $this->spec($first, 'Allumage', '7 niveaux', 1);
        $this->spec($first, 'Type', 'Gaz', 2);
        $this->spec($second, 'Puissance du gaz', '10 kW', 0);
        $this->spec($second, 'Type', 'Gaz', 2);

        $this->compare([$first->slug, $second->slug])
            ->assertOk()
            ->assertSee('Puissance du gaz')
            ->assertSee('12 kW')
            ->assertSee('10 kW')
            ->assertSee('Allumage')
            ->assertSee('Non renseigné')
            ->assertSee('id="compare-diff-only"', false)
            ->assertSee('data-differs="1"', false)
            ->assertSee('data-differs="0"', false);
    }

    public function test_incompatible_categories_are_not_compared(): void
    {
        $rootOne = $this->category('chauffage', null, 'Chauffage');
        $childOne = $this->category('fours', $rootOne->id, 'Fours');
        $rootTwo = $this->category('froid', null, 'Froid');
        $childTwo = $this->category('refrigerateurs', $rootTwo->id, 'Réfrigérateurs');
        $first = $this->product($childOne, 'produit-un');
        $second = $this->product($childTwo, 'produit-deux');

        $this->compare([$first->slug, $second->slug])
            ->assertOk()
            ->assertViewHas('compatible', false)
            ->assertSee('Comparaison impossible')
            ->assertSee($first->name)
            ->assertSee($second->name)
            ->assertDontSee('compare-table-wrap', false);
    }

    public function test_unavailable_products_are_excluded_from_compare(): void
    {
        $category = $this->category('chauffage', null, 'Chauffage');
        $first = $this->product($category, 'produit-un');
        $second = $this->product($category, 'produit-deux');
        $hidden = $this->product($category, 'produit-masque', ['is_visible' => false]);
        $draft = $this->product($category, 'produit-brouillon', ['status' => 'draft']);
        $archived = $this->product($category, 'produit-archive', ['status' => 'archived']);
        $rupture = $this->product($category, 'produit-rupture-expiree', [
            'manual_badges' => ['rupture'],
            'rupture_activated_at' => now()->subDays(16),
        ]);

        $this->compare([
            $first->slug,
            $second->slug,
            $hidden->slug,
            $draft->slug,
            $archived->slug,
            $rupture->slug,
        ])
            ->assertOk()
            ->assertViewHas('products', fn ($items) => $items->pluck('slug')->all() === [$first->slug, $second->slug])
            ->assertSee('ne sont plus disponibles')
            ->assertDontSee($hidden->name)
            ->assertDontSee($draft->name)
            ->assertDontSee($archived->name)
            ->assertDontSee($rupture->name);
    }

    public function test_badges_are_preserved_and_no_price_is_displayed(): void
    {
        $category = $this->category('chauffage', null, 'Chauffage');
        $first = $this->product($category, 'produit-un', [
            'manual_badges' => ['best_seller', 'stock_limited'],
        ]);
        $second = $this->product($category, 'produit-deux', [
            'manual_badges' => ['rupture'],
            'rupture_activated_at' => now(),
        ]);

        $this->compare([$first->slug, $second->slug])
            ->assertOk()
            ->assertSee('Meilleure vente')
            ->assertSee('Stock limité')
            ->assertSee('Nouveau')
            ->assertSee('Rupture de stock')
            ->assertDontSee('Prix');
    }
}
