<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Support\CompareSelection;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class CompareController extends Controller
{
    public function index(Request $request): View
    {
        $rawSlugs = $request->input('produits', []);
        $slugs = CompareSelection::normalize(is_array($rawSlugs) ? $rawSlugs : [$rawSlugs]);
        $products = $this->products($slugs);

        return view('compare.index', [
            'products' => $products,
            'rows' => $this->specRows($products),
            'compatible' => $this->isCompatible($products),
            'unavailableSlugs' => array_values(array_diff($slugs, $products->pluck('slug')->all())),
            'slugs' => $slugs,
        ]);
    }

    private function products(array $slugs): Collection
    {
        if ($slugs === []) {
            return collect();
        }

        $columns = [
            'id',
            'category_id',
            'name',
            'slug',
            'sku',
            'stock',
            'status',
            'is_visible',
            'published_at',
            'created_at',
            'manual_badges',
            'rupture_activated_at',
        ];

        $relations = [
            'primaryImage:id,product_id,path,alt,width,height,is_primary,position',
            'category:id,name,slug,parent_id,status',
            'category.parent:id,name,slug,parent_id,status',
        ];

        if (Schema::hasColumn('products', 'brand_id') && Schema::hasTable('brands')) {
            $columns[] = 'brand_id';
            $relations[] = 'brand:id,name,slug,status,logo_path';
        }

        if (Schema::hasTable('product_specs')) {
            $relations[] = 'specs:id,product_id,label,value,position';
        }

        return Product::query()
            ->publicVisible()
            ->whereIn('slug', $slugs)
            ->with($relations)
            ->get($columns)
            ->sortBy(fn (Product $product) => array_search($product->slug, $slugs, true))
            ->values();
    }

    private function specRows(Collection $products): array
    {
        $labels = [];

        foreach ($products as $product) {
            foreach ($this->specsOf($product) as $spec) {
                $label = trim((string) $spec->label);

                if ($label === '') {
                    continue;
                }

                $key = Str::slug($label);

                if (! array_key_exists($key, $labels)) {
                    $labels[$key] = $label;
                }
            }
        }

        $rows = [];

        foreach ($labels as $key => $label) {
            $values = [];

            foreach ($products as $product) {
                $value = 'Non renseigné';

                foreach ($this->specsOf($product) as $spec) {
                    if (Str::slug((string) $spec->label) !== $key) {
                        continue;
                    }

                    $candidate = trim((string) $spec->value);

                    if ($candidate !== '') {
                        $value = $candidate;
                    }

                    break;
                }

                $values[$product->id] = $value;
            }

            $rows[] = [
                'key' => $key,
                'label' => $label,
                'values' => $values,
                'differs' => count(array_unique(array_values($values))) > 1,
            ];
        }

        return $rows;
    }

    private function specsOf(Product $product): Collection
    {
        return $product->relationLoaded('specs') ? $product->specs : collect();
    }

    private function isCompatible(Collection $products): bool
    {
        $roots = $products->map(function (Product $product) {
            $category = $product->category;

            return $category ? (int) ($category->parent_id ?: $category->id) : null;
        })->unique();

        return $roots->count() === 1 && $roots->first() !== null;
    }
}
