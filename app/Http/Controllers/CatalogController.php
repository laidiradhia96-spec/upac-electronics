<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Services\HeroMediaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function home(HeroMediaService $heroMediaService): View
    {
        $brandsEnabled = Schema::hasTable('brands') && Schema::hasColumn('products', 'brand_id');

        $heroMedia = $heroMediaService->active();
        $configuredHeroVideo = collect(config('site.hero.slides', []))
            ->contains(fn ($slide) => is_array($slide)
                && ($slide['type'] ?? null) === 'video'
                && filled($slide['src'] ?? null)
                && is_file(public_path((string) $slide['src'])));
        $heroHasVideo = $heroMedia ? $heroMedia->isVideo() : $configuredHeroVideo;

        $with = [
            'category:id,name,slug',
            'primaryImage:id,product_id,path,alt,width,height,is_primary,position',
        ];
        if ($brandsEnabled) {
            $with[] = 'brand:id,name,logo_path';
        }

        $baseProductQuery = fn () => Product::query()
            ->publicVisible()
            ->select('id', 'category_id', 'name', 'slug', 'sku', 'stock', 'published_at', 'created_at', 'manual_badges')
            ->with($with);

        $allProducts = $baseProductQuery()
            ->orderByDesc('published_at')
            ->orderByDesc('created_at')
            ->get();

        $newest = $baseProductQuery()
            ->where(fn ($query) => $query
                ->where('published_at', '>=', now()->subDays(30))
                ->orWhere(fn ($q) => $q->whereNull('published_at')->where('created_at', '>=', now()->subDays(30))))
            ->orderByDesc('published_at')
            ->orderByDesc('created_at')
            ->get();

        $bestSellers = $baseProductQuery()
            ->whereJsonContains('manual_badges', 'best_seller')
            ->whereJsonDoesntContain('manual_badges', 'rupture')
            ->orderByDesc('published_at')
            ->orderByDesc('created_at')
            ->get();

        $families = Category::query()
            ->active()
            ->whereNull('parent_id')
            ->orderBy('display_order')
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'description', 'image_path']);

        $brands = Schema::hasTable('brands')
            ? Brand::query()
                ->active()
                ->orderBy('display_order')
                ->orderBy('name')
                ->get(['id', 'name', 'slug', 'logo_path'])
            : collect();

        return view('home', [
            'bestSellers' => $bestSellers,
            'allProducts' => $allProducts,
            'newest' => $newest,
            'heroMedia' => $heroMedia,
            'heroHasVideo' => $heroHasVideo,
            'families' => $families,
            'brands' => $brands,
        ]);
    }

    public function index(Request $request): View
    {
        $categories = Category::query()
            ->active()
            ->whereNull('parent_id')
            ->orderBy('display_order')
            ->orderBy('name')
            ->get(['id', 'name', 'slug']);

        $children = Category::query()
            ->active()
            ->whereIn('parent_id', $categories->pluck('id'))
            ->orderBy('display_order')
            ->orderBy('name')
            ->get(['id', 'parent_id', 'name', 'slug']);

        $allCategoryIds = $categories->pluck('id')->merge($children->pluck('id'));
        $rawCounts = Product::query()
            ->publicVisible()
            ->whereIn('category_id', $allCategoryIds)
            ->selectRaw('category_id, COUNT(*) as aggregate')
            ->groupBy('category_id')
            ->pluck('aggregate', 'category_id');

        $childrenByParent = $children->groupBy('parent_id');
        $categoryCounts = [];
        foreach ($categories as $top) {
            $ids = ($childrenByParent[$top->id] ?? collect())->pluck('id')->push($top->id);
            $categoryCounts[$top->id] = $ids->sum(fn ($id) => (int) ($rawCounts[$id] ?? 0));
        }

        $q = trim((string) $request->query('q'));
        $sort = (string) $request->query('sort', 'newest');
        if (! in_array($sort, ['relevance', 'newest'], true)) {
            $sort = 'newest';
        }
        $categorySlug = trim((string) $request->query('category', ''));
        $subSlug = trim((string) $request->query('sub', ''));
        $availability = (string) $request->query('availability', '');
        if ($availability !== 'in_stock') {
            $availability = '';
        }

        $category = null;
        $subcategory = null;
        $brandsEnabled = Schema::hasTable('brands') && Schema::hasColumn('products', 'brand_id');

        $isSqlite = DB::connection()->getDriverName() === 'sqlite';

        $baseFilters = function ($query) use ($q, $isSqlite) {
            return $query->publicVisible()
                ->when(mb_strlen($q) >= 2, fn ($inner) => $isSqlite
                    ? $inner->where(function ($search) use ($q) {
                        $search->where('name', 'like', "%{$q}%")
                            ->orWhere('description', 'like', "%{$q}%");
                    })
                    : $inner->whereFullText(['name', 'description'], $q));
        };

        $with = [
            'category:id,name,slug',
            'primaryImage:id,product_id,path,alt,width,height,is_primary,position',
        ];
        if ($brandsEnabled) {
            $with[] = 'brand:id,name,logo_path';
        }

        $productsQuery = $baseFilters(Product::query())
            ->select('id', 'category_id', 'name', 'slug', 'sku', 'stock', 'published_at', 'created_at', 'manual_badges')
            ->with($with);

        if ($categorySlug !== '') {
            $category = $categories->firstWhere('slug', $categorySlug);

            if (! $category) {
                $matchedChild = $children->firstWhere('slug', $categorySlug);
                if ($matchedChild) {
                    $category = $categories->firstWhere('id', $matchedChild->parent_id);
                    $subcategory = $matchedChild;
                }
            }

            if ($category) {
                $kids = $childrenByParent[$category->id] ?? collect();

                if (! $subcategory && $subSlug !== '') {
                    $subcategory = $kids->firstWhere('slug', $subSlug);
                }

                if ($subSlug !== '' && ! $subcategory) {
                    $productsQuery->whereRaw('0 = 1');
                } elseif ($subcategory) {
                    $productsQuery->where('category_id', $subcategory->id);
                } else {
                    $productsQuery->whereIn('category_id', $kids->pluck('id')->push($category->id));
                }
            } else {
                $productsQuery->whereRaw('0 = 1');
            }
        } elseif ($subSlug !== '') {
            $productsQuery->whereRaw('0 = 1');
        }

        $invalidCategory = $categorySlug !== '' && ! $category;
        $inStockCount = 0;
        if (! $invalidCategory) {
            $inStockCount = $baseFilters(Product::query())
                ->when($category, function ($query) use ($category, $childrenByParent, $subcategory, $subSlug) {
                    if ($subcategory) {
                        return $query->where('category_id', $subcategory->id);
                    }
                    if ($subSlug !== '') {
                        return $query->whereRaw('0 = 1');
                    }
                    $kids = $childrenByParent[$category->id] ?? collect();

                    return $query->whereIn('category_id', $kids->pluck('id')->push($category->id));
                })
                ->where('stock', '>', 0)
                ->count();
        }

        if ($availability === 'in_stock') {
            $productsQuery->where('stock', '>', 0);
        }

        match ($sort) {
            'relevance' => mb_strlen($q) >= 2
                ? ($isSqlite
                    ? $productsQuery->orderByRaw('CASE WHEN name LIKE ? THEN 0 ELSE 1 END, created_at DESC', ["%{$q}%"])
                    : $productsQuery->orderByRaw('MATCH(name, description) AGAINST (? IN NATURAL LANGUAGE MODE) DESC', [$q]))
                : $productsQuery->orderByDesc('created_at'),
            default => $productsQuery->orderByDesc('created_at'),
        };

        $products = $productsQuery
            ->paginate(12)
            ->withQueryString();

        $subcategoryCounts = [];
        $subcategories = collect();
        if ($category) {
            $subcategories = $childrenByParent[$category->id] ?? collect();
            $subcategoryCounts = $subcategories
                ->mapWithKeys(fn ($child) => [$child->id => (int) ($rawCounts[$child->id] ?? 0)])
                ->all();
        }

        $filtersActive = $q !== '' || $categorySlug !== '' || $subSlug !== '' || $availability !== '' || $sort !== 'newest';

        return view('catalog.index', [
            'categories' => $categories,
            'categoryCounts' => $categoryCounts,
            'subcategories' => $subcategories,
            'subcategoryCounts' => $subcategoryCounts,
            'products' => $products,
            'category' => $category,
            'subcategory' => $subcategory,
            'q' => $q,
            'sort' => $sort,
            'availability' => $availability,
            'inStockCount' => $inStockCount,
            'filtersActive' => $filtersActive,
        ]);
    }

    public function show(string $slug): View
    {
        $brandsEnabled = Schema::hasTable('brands') && Schema::hasColumn('products', 'brand_id');
        $specsEnabled = Schema::hasTable('product_specs') && Schema::hasColumn('products', 'datasheet_path');

        $with = [
            'category:id,parent_id,name,slug',
            'category.parent:id,name,slug',
            'images:id,product_id,path,alt,width,height,is_primary,position',
        ];
        if ($brandsEnabled) {
            $with[] = 'brand:id,name,logo_path';
        }
        if ($specsEnabled) {
            $with[] = 'specs:id,product_id,label,value,position';
        }

        $product = Product::query()
            ->publicVisible()
            ->where('slug', $slug)
            ->with($with)
            ->firstOrFail();

        $related = $this->findRelated($product, $brandsEnabled);

        return view('catalog.show', ['product' => $product, 'related' => $related, 'brandsEnabled' => $brandsEnabled, 'specsEnabled' => $specsEnabled]);
    }

    private function findRelated(Product $product, bool $brandsEnabled)
    {
        $with = ['primaryImage:id,product_id,path,is_primary,position', 'category:id,parent_id,name,slug'];
        if ($brandsEnabled) {
            $with[] = 'brand:id,name,logo_path';
        }

        $selectAndEager = fn ($query) => $query
            ->select('id', 'category_id', 'name', 'slug', 'sku', 'stock', 'published_at', 'created_at', 'manual_badges')
            ->with($with);

        $sameSub = $selectAndEager(
            Product::query()
                ->publicVisible()
                ->whereKeyNot($product->id)
                ->where('category_id', $product->category_id)
                ->orderByDesc('created_at')
        )->take(4)->get();

        if ($sameSub->count() >= 4 || $product->category === null) {
            return $sameSub->take(4)->values();
        }

        $rootId = $product->category->parent_id ?? $product->category->id;
        $childIds = Category::query()
            ->active()
            ->where('parent_id', $rootId)
            ->orWhere('id', $rootId)
            ->pluck('id')
            ->all();
        $familyIds = array_values(array_unique(array_merge([$rootId], $childIds)));

        $excluded = $sameSub->pluck('id')->push($product->id)->all();

        $missing = 4 - $sameSub->count();

        if ($missing <= 0) {
            return $sameSub->values();
        }

        $fromFamily = $selectAndEager(
            Product::query()
                ->publicVisible()
                ->whereKeyNot($excluded)
                ->where('category_id', '!=', $product->category_id)
                ->whereIn('category_id', $familyIds)
                ->orderByDesc('created_at')
        )->take($missing)->get();

        return $sameSub->concat($fromFamily)->take(4)->values();
    }
}
