<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Services\HeroMediaService;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(HeroMediaService $heroMediaService): View
    {
        $brandsEnabled = Schema::hasTable('brands');
        $brandsCount = $brandsEnabled ? Brand::count() : null;
        $typesCount = Schema::hasTable('product_types') && class_exists(\App\Models\ProductType::class) ? \App\Models\ProductType::count() : null;

        $brands = $brandsEnabled
            ? Brand::query()
                ->active()
                ->orderBy('display_order')
                ->orderBy('name')
                ->get(['id', 'name', 'slug', 'logo_path', 'status', 'display_order'])
            : collect();

        $familles = Category::query()
            ->active()
            ->whereNull('parent_id')
            ->orderBy('display_order')
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'description', 'image_path', 'status', 'display_order']);

        return view('admin.settings.index', [
            'appVersion' => app()->version(),
            'phpVersion' => PHP_VERSION,
            'environment' => app()->environment(),
            'productsCount' => Product::count(),
            'activeProductsCount' => Product::active()->count(),
            'categoriesCount' => Category::count(),
            'subcategoriesCount' => Category::whereNotNull('parent_id')->count(),
            'brandsCount' => $brandsCount,
            'typesCount' => $typesCount,
            'heroSlides' => collect(config('site.hero.slides', [])),
            'heroMedia' => $heroMediaService->active(),
            'previousHeroMedia' => $heroMediaService->previous(),
            'heroMediaHistory' => $heroMediaService->history(),
            'brands' => $brands,
            'showrooms' => collect(config('site.showrooms', [])),
            'familles' => $familles,
        ]);
    }
}
