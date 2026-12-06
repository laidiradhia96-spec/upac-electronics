<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\BrandController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\HeroMediaController as AdminHeroMediaController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\AboutController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CompareController;
use App\Http\Controllers\GroupController;
use App\Http\Controllers\HeroMediaController;
use App\Http\Controllers\MediaController;
use Illuminate\Support\Facades\Route;

Route::get('/', [CatalogController::class, 'home'])->name('home');
Route::get('/a-propos', [AboutController::class, 'index'])->name('about.index');
Route::get('/notre-groupe', [GroupController::class, 'index'])->name('group.index');

Route::get('/catalogue', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/produit/{slug}', [CatalogController::class, 'show'])->name('catalog.show');
Route::get('/comparateur', [CompareController::class, 'index'])->name('compare.index');
Route::get('/media/{image}', [MediaController::class, 'show'])->name('media.show')->whereNumber('image');
Route::get('/media/brands/{brand}', [MediaController::class, 'showBrand'])->name('media.brand')->whereNumber('brand');
Route::get('/media/categories/{category}', [MediaController::class, 'showCategory'])->name('media.category')->whereNumber('category');
Route::get('/media/datasheets/{product}', [MediaController::class, 'showDatasheet'])->name('media.datasheets.show')->whereNumber('product');
Route::get('/media/hero/{heroMedia}', [HeroMediaController::class, 'show'])->name('media.hero.show')->whereNumber('heroMedia');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('login', [AuthController::class, 'showLogin'])
        ->name('login.show')
        ->middleware('guest');
    Route::post('login', [AuthController::class, 'login'])
        ->name('login')
        ->middleware(['guest', 'throttle:5,1']);
    Route::post('logout', [AuthController::class, 'logout'])
        ->name('logout')
        ->middleware('auth');

    Route::middleware(['auth', 'admin'])->group(function () {
        Route::resource('categories', CategoryController::class)
            ->only(['index', 'create', 'store', 'edit', 'update', 'destroy'])
            ->parameters(['categories' => 'category']);
        Route::post('categories/{category}/remove-image', [CategoryController::class, 'removeImage'])
            ->name('categories.removeImage');
        Route::get('subcategories', [CategoryController::class, 'subcategories'])->name('subcategories.index');
        Route::get('subcategories/create', [CategoryController::class, 'createSubcategory'])->name('subcategories.create');
        Route::resource('brands', BrandController::class)
            ->only(['index', 'create', 'store', 'edit', 'update', 'destroy'])
            ->parameters(['brands' => 'brand']);
        Route::post('brands/{brand}/remove-logo', [BrandController::class, 'removeLogo'])
            ->name('brands.removeLogo');
        Route::get('settings', [SettingsController::class, 'index'])->name('settings.index');
        Route::post('settings/hero-media', [AdminHeroMediaController::class, 'store'])->name('hero-media.store');
        Route::get('settings/hero-media/{heroMedia}/preview', [AdminHeroMediaController::class, 'preview'])->name('hero-media.preview')->whereNumber('heroMedia');
        Route::post('settings/hero-media/{heroMedia}/activate', [AdminHeroMediaController::class, 'activate'])->name('hero-media.activate')->whereNumber('heroMedia');
        Route::post('settings/hero-media/rollback', [AdminHeroMediaController::class, 'rollback'])->name('hero-media.rollback');
        Route::resource('products', ProductController::class)
            ->only(['index', 'create', 'store', 'edit', 'update', 'destroy'])
            ->parameters(['products' => 'product']);
        Route::post('products/{product}/visibility', [ProductController::class, 'toggleVisibility'])
            ->name('products.visibility');
        Route::post('products/{product}/images', [ProductController::class, 'storeImage'])
            ->name('products.images.store');
        Route::post('products/{product}/images/{image}/primary', [ProductController::class, 'setPrimary'])
            ->name('products.images.primary');
        Route::delete('products/{product}/images/{image}', [ProductController::class, 'destroyImage'])
            ->name('products.images.destroy');
        Route::post('products/{product}/images/{image}/move', [ProductController::class, 'moveImage'])
            ->name('products.images.move');
        Route::post('products/{product}/images/{image}', [ProductController::class, 'updateImage'])
            ->name('products.images.update');
    });
});
