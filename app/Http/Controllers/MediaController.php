<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class MediaController extends Controller
{
    private const ALLOWED_MIMES = ['image/jpeg', 'image/png', 'image/webp'];

    private const ALLOWED_BRAND_MIMES = ['image/jpeg', 'image/png', 'image/webp', 'image/svg+xml'];

    public function show(ProductImage $image): Response
    {
        abort_unless(str_starts_with($image->path, 'products/'), 404);
        abort_unless(Product::publicVisible()->whereKey($image->product_id)->exists(), 404);

        $disk = Storage::disk('public');

        abort_unless($disk->exists($image->path), 404);

        $mime = $disk->mimeType($image->path);

        abort_unless(in_array($mime, self::ALLOWED_MIMES, true), 404);

        return response()->file($disk->path($image->path), [
            'Content-Type' => $mime,
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    public function showCategory($category): Response
    {
        abort_unless(Schema::hasTable('categories'), 404);

        $category = Category::find((int) $category);

        abort_unless($category, 404);

        $path = (string) $category->image_path;

        abort_unless(str_starts_with($path, 'categories/'), 404);

        $disk = Storage::disk('public');

        abort_unless($disk->exists($path), 404);

        $mime = $disk->mimeType($path);

        abort_unless(in_array($mime, self::ALLOWED_MIMES, true), 404);

        return response()->file($disk->path($path), [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    public function showDatasheet($product): Response
    {
        abort_unless(Schema::hasTable('products') && Schema::hasColumn('products', 'datasheet_path'), 404);

        $product = Product::publicVisible()->find((int) $product);

        abort_unless($product, 404);

        $path = (string) $product->datasheet_path;

        abort_unless(str_starts_with($path, 'datasheets/products/'), 404);

        $disk = Storage::disk('public');

        abort_unless($disk->exists($path), 404);

        return response()->file($disk->path($path), [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$product->slug.'-fiche-technique.pdf"',
            'Content-Length' => (string) $disk->size($path),
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    public function showBrand($brand): Response
    {
        abort_unless(Schema::hasTable('brands'), 404);

        $brand = Brand::find((int) $brand);

        abort_unless($brand, 404);

        $path = (string) $brand->logo_path;

        abort_unless(str_starts_with($path, 'brands/'), 404);

        $disk = Storage::disk('public');

        abort_unless($disk->exists($path), 404);

        $mime = $disk->mimeType($path);

        if (strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'svg') {
            abort_unless(in_array($mime, ['image/svg+xml', 'text/plain', 'text/xml', 'application/xml'], true), 404);
        } else {
            abort_unless(in_array($mime, self::ALLOWED_BRAND_MIMES, true), 404);
        }

        return response()->file($disk->path($path), [
            'Content-Type' => $mime === 'image/svg+xml' ? 'image/svg+xml; charset=utf-8' : $mime,
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'",
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
