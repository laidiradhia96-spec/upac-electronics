<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductImageRequest;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));
        $status = (string) $request->query('status', '');
        $categoryId = $request->query('category_id');

        $brandsEnabled = $this->brandsEnabled();

        $with = ['category:id,name', 'primaryImage:id,product_id,path,is_primary,position'];
        if ($brandsEnabled) {
            $with[] = 'brand:id,name,logo_path';
        }

        $products = Product::query()
            ->select('id', 'category_id', 'name', 'slug', 'sku', 'status', 'stock', 'is_visible', 'manual_badges', 'rupture_activated_at')
            ->with($with)
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('name', 'like', "%{$q}%")
                        ->orWhere('sku', 'like', "%{$q}%");
                });
            })
            ->when(in_array($status, ['draft', 'active', 'archived'], true), fn ($query) => $query->where('status', $status))
            ->when($categoryId, fn ($query) => $query->where('category_id', (int) $categoryId))
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString();

        $categories = Category::query()->orderBy('name')->get(['id', 'name']);

        return view('admin.products.index', [
            'products' => $products,
            'categories' => $categories,
            'q' => $q,
            'status' => $status,
            'categoryId' => $categoryId,
            'brandsEnabled' => $brandsEnabled,
        ]);
    }

    public function create(): View
    {
        return view('admin.products.form', [
            'product' => new Product,
            'categories' => $this->categoryOptions(),
            'brands' => $this->brandOptions(),
            'brandsEnabled' => $this->brandsEnabled(),
            'specsEnabled' => $this->catalogRichEnabled(),
        ]);
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $data = $this->validatedData($request);
        unset($data['images'], $data['alts'], $data['specs'], $data['datasheet'], $data['remove_datasheet']);

        $files = $request->file('images', []);
        $alts = $request->validated('alts', []);
        $specRows = $this->specRows($request);
        $datasheet = $request->file('datasheet');
        $storedFolder = null;

        try {
            $product = DB::transaction(function () use ($data, $files, $alts, $specRows, $datasheet, &$storedFolder) {
                $product = Product::create($data);
                $storedFolder = (int) $product->id;
                $product->publishIfNeeded();
                $product->syncRuptureTimestamp(false);
                $product->save();
                $this->attachImages($product, $files, $alts);
                $this->syncSpecs($product, $specRows);

                if ($datasheet) {
                    $path = $datasheet->store("datasheets/products/{$product->id}", 'public');
                    $product->forceFill(['datasheet_path' => $path])->save();
                }

                return $product;
            });
        } catch (\Throwable $e) {
            report($e);

            if ($storedFolder) {
                foreach (["products/{$storedFolder}", "datasheets/products/{$storedFolder}"] as $folder) {
                    try {
                        Storage::disk('public')->deleteDirectory($folder);
                    } catch (\Throwable $cleanupError) {
                        report($cleanupError);
                    }
                }
            }

            return back()
                ->withInput()
                ->withErrors(['images' => "Erreur technique lors de l'enregistrement. Vérifiez que les migrations sont appliquées sur cette base (voir journal serveur ou logs/laravel.log). Aucun produit n'a été enregistré."]);
        }

        $message = count($files) > 0
            ? "Produit « {$product->name} » créé avec ".count($files).' image(s).'
            : "Produit « {$product->name} » créé.";

        return redirect()
            ->route('admin.products.edit', $product)
            ->with('status', $message);
    }

    public function edit(Product $product): View
    {
        $product->load(['images:id,product_id,path,alt,width,height,is_primary,position', 'category:id,name', 'specs:id,product_id,label,value,position']);

        return view('admin.products.form', [
            'product' => $product,
            'categories' => $this->categoryOptions(),
            'brands' => $this->brandOptions(),
            'brandsEnabled' => $this->brandsEnabled(),
            'specsEnabled' => $this->catalogRichEnabled(),
        ]);
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $data = $this->validatedData($request);
        unset($data['images'], $data['alts'], $data['specs'], $data['datasheet'], $data['remove_datasheet']);

        $specRows = $this->specRows($request);
        $datasheet = $request->file('datasheet');
        $oldDatasheet = $product->datasheet_path;
        $wasRupture = $product->ruptureActive();

        $removeDatasheet = $request->boolean('remove_datasheet');
        $newDatasheet = null;

        try {
            DB::transaction(function () use ($product, $data, $specRows, $datasheet, $removeDatasheet, $wasRupture, &$newDatasheet) {
                $product->update($data);
                $product->publishIfNeeded();
                $product->syncRuptureTimestamp($wasRupture);
                $product->save();

                if ($datasheet) {
                    $newDatasheet = $datasheet->store("datasheets/products/{$product->id}", 'public');
                    $product->forceFill(['datasheet_path' => $newDatasheet])->save();
                } elseif ($removeDatasheet) {
                    $product->forceFill(['datasheet_path' => null])->save();
                }

                $this->syncSpecs($product, $specRows);
            });
        } catch (\Throwable $e) {
            report($e);

            if ($newDatasheet) {
                try {
                    Storage::disk('public')->delete($newDatasheet);
                } catch (\Throwable $cleanupError) {
                    report($cleanupError);
                }
            }

            return back()
                ->withInput()
                ->withErrors(['specs' => "Les informations n'ont pas été enregistrées. L'état précédent du produit est conservé."]);
        }

        $newDatasheet = $product->datasheet_path;

        if (($removeDatasheet || $datasheet) && $oldDatasheet && $oldDatasheet !== $newDatasheet) {
            $this->silentlyDeleteManagedFile($oldDatasheet);
        }

        return redirect()
            ->route('admin.products.edit', $product)
            ->with('status', "Produit « {$product->name} » mis à jour.");
    }

    public function toggleVisibility(Product $product): RedirectResponse
    {
        if ($product->is_visible) {
            $product->hide();
            $message = "Produit « {$product->name} » masqué.";
        } else {
            $product->unhide();
            $message = "Produit « {$product->name} » réaffiché.";
        }

        $product->save();

        return back()->with('status', $message);
    }

    public function destroy(Product $product): RedirectResponse
    {
        if (Schema::hasTable('order_items') && DB::table('order_items')->where('product_id', $product->id)->exists()) {
            return back()->with('error', "Le produit « {$product->name} » est lié à des commandes historiques et ne peut pas être supprimé.");
        }

        $product->delete();

        return redirect()
            ->route('admin.products.index')
            ->with('status', "Produit « {$product->name} » supprimé.");
    }

    public function storeImage(ProductImageRequest $request, Product $product): RedirectResponse
    {
        try {
            DB::transaction(function () use ($request, $product) {
                $images = $request->file('images', []);

                if ($images !== []) {
                    $this->attachImages($product, $images, $request->validated('alts', []));

                    return;
                }

                $single = $request->file('image');
                $this->attachImages($product, [$single], [$request->validated('alt')]);
            });
        } catch (\Throwable $e) {
            report($e);

            return back()->withErrors([
                'image' => "Les images n'ont pas été enregistrées. Aucune modification n'a été conservée.",
            ]);
        }

        return back()->with('status', 'Image(s) ajoutée(s).');
    }

    public function setPrimary(Product $product, ProductImage $image): RedirectResponse
    {
        abort_unless($image->product_id === $product->id, 404);

        DB::transaction(function () use ($product, $image) {
            $product->images()->where('is_primary', true)->update(['is_primary' => false]);
            $image->forceFill(['is_primary' => true])->save();
        });

        return back()->with('status', 'Image principale définie.');
    }

    public function destroyImage(Product $product, ProductImage $image): RedirectResponse
    {
        abort_unless($image->product_id === $product->id, 404);

        $path = $image->path;

        DB::transaction(function () use ($product, $image) {
            $image->delete();

            if ($image->is_primary) {
                $product->images()
                    ->orderBy('position')
                    ->first()
                    ?->forceFill(['is_primary' => true])
                    ->save();
            }
        });

        try {
            Storage::disk('public')->delete($path);
        } catch (\Throwable $e) {
            report($e);
        }

        return back()->with('status', 'Image supprimée.');
    }

    public function moveImage(Request $request, Product $product, ProductImage $image): RedirectResponse
    {
        abort_unless($image->product_id === $product->id, 404);

        $direction = (string) $request->input('direction');
        abort_unless(in_array($direction, ['up', 'down'], true), 422);

        DB::transaction(function () use ($product, $image, $direction) {
            $images = $product->images()->orderBy('position')->orderBy('id')->get(['id', 'position']);
            $ordered = $images->values();
            $index = $ordered->search(fn ($item) => $item->id === $image->id);

            if ($index === false) {
                return;
            }

            $target = $direction === 'up' ? $index - 1 : $index + 1;

            if ($target < 0 || $target >= $ordered->count()) {
                return;
            }

            $temp = $ordered[$index];
            $ordered[$index] = $ordered[$target];
            $ordered[$target] = $temp;

            foreach ($ordered as $position => $item) {
                ProductImage::query()->whereKey($item->id)->update(['position' => $position]);
            }
        });

        return back()->with('status', 'Ordre des images mis à jour.');
    }

    public function updateImage(Request $request, Product $product, ProductImage $image): RedirectResponse
    {
        abort_unless($image->product_id === $product->id, 404);

        $validated = $request->validate(
            ['alt' => ['nullable', 'string', 'max:255']],
            ['alt.max' => 'Le texte alternatif ne doit pas dépasser 255 caractères.']
        );

        $image->forceFill(['alt' => $validated['alt'] ?? null])->save();

        return back()->with('status', 'Texte alternatif enregistré.');
    }

    private function categoryOptions()
    {
        $roots = Category::query()
            ->whereNull('parent_id')
            ->with(['children' => fn ($q) => $q->orderBy('display_order')->orderBy('name')])
            ->orderBy('display_order')
            ->orderBy('name')
            ->get(['id', 'parent_id', 'name', 'display_order']);

        return $roots;
    }

    private function brandsEnabled(): bool
    {
        return Schema::hasTable('brands') && Schema::hasColumn('products', 'brand_id');
    }

    private function brandOptions()
    {
        if (! $this->brandsEnabled()) {
            return collect();
        }

        return Brand::query()
            ->orderBy('display_order')
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    private function attachImages(Product $product, array $files, array $alts): void
    {
        $files = array_values(array_filter($files));

        if ($files === []) {
            return;
        }

        $startPosition = $product->images()->max('position');
        $position = $startPosition === null ? 0 : ((int) $startPosition) + 1;
        $canBePrimary = ! $product->images()->exists();
        $storedPaths = [];

        try {
            foreach ($files as $index => $file) {
                if (! $file) {
                    continue;
                }

                $path = $file->store("products/{$product->id}", 'public');
                $storedPaths[] = $path;
                [$width, $height] = $file->dimensions();

                $product->images()->create([
                    'path' => $path,
                    'alt' => $alts[$index] ?? null,
                    'width' => $width ?: null,
                    'height' => $height ?: null,
                    'is_primary' => $canBePrimary && ($position === 0) && $index === 0,
                    'position' => $position,
                ]);

                $position++;
            }
        } catch (\Throwable $e) {
            foreach ($storedPaths as $storedPath) {
                try {
                    Storage::disk('public')->delete($storedPath);
                } catch (\Throwable $cleanupError) {
                    report($cleanupError);
                }
            }

            throw $e;
        }
    }

    private function specRows(ProductRequest $request): array
    {
        $rows = (array) $request->validated('specs', []);
        $out = [];

        foreach ($rows as $row) {
            $label = trim((string) ($row['label'] ?? ''));
            $value = trim((string) ($row['value'] ?? ''));

            if ($label === '' && $value === '') {
                continue;
            }

            $out[] = ['label' => $label, 'value' => $value];
        }

        return $out;
    }

    private function syncSpecs(Product $product, array $rows): void
    {
        if (! $this->catalogRichEnabled()) {
            return;
        }

        $product->specs()->delete();
        $position = 0;

        foreach ($rows as $row) {
            $product->specs()->create([
                'label' => $row['label'],
                'value' => $row['value'],
                'position' => $position,
            ]);

            $position++;
        }
    }

    private function silentlyDeleteManagedFile(?string $path): void
    {
        if (! $path) {
            return;
        }

        if (! (str_starts_with($path, 'datasheets/products/') || str_starts_with($path, 'brands/'))) {
            return;
        }

        try {
            Storage::disk('public')->delete($path);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    private function validatedData(ProductRequest $request): array
    {
        $data = $request->validated();

        if (! $this->brandsEnabled()) {
            unset($data['brand_id']);
        }

        if (! Schema::hasColumn('products', 'manual_badges')) {
            unset($data['manual_badges']);
        }

        return $data;
    }

    private function catalogRichEnabled(): bool
    {
        return Schema::hasTable('product_specs')
            && Schema::hasColumn('products', 'datasheet_path')
            && Schema::hasColumn('products', 'manual_badges');
    }
}
