<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        $categories = Category::query()
            ->whereNull('parent_id')
            ->withCount(['products', 'children'])
            ->orderBy('display_order')
            ->orderBy('name')
            ->get(['id', 'parent_id', 'name', 'slug', 'status', 'display_order']);

        return view('admin.categories.index', ['categories' => $categories]);
    }

    public function subcategories(): View
    {
        $roots = Category::query()
            ->whereNull('parent_id')
            ->with(['children' => fn ($q) => $q->withCount('products')->withCount('children')->orderBy('display_order')->orderBy('name')])
            ->orderBy('display_order')
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'status', 'display_order']);

        $subcategoriesCount = Category::query()->whereNotNull('parent_id')->count();

        return view('admin.subcategories.index', [
            'roots' => $roots,
            'subcategoriesCount' => $subcategoriesCount,
        ]);
    }

    public function createSubcategory(Request $request): View|RedirectResponse
    {
        $parent = $request->query('parent') !== null
            ? Category::whereNull('parent_id')->find((int) $request->query('parent'))
            : null;

        if (! $parent) {
            return redirect()
                ->route('admin.subcategories.index')
                ->withErrors(['parent' => 'Choisissez d’abord une catégorie parente racine avant de créer une sous-catégorie.']);
        }

        return view('admin.subcategories.form', [
            'parent' => $parent,
            'category' => new Category(['parent_id' => $parent->id, 'status' => 'active', 'display_order' => 0]),
        ]);
    }

    public function create(): View
    {
        $parentId = (int) request()->query('parent');

        return view('admin.categories.form', [
            'category' => new Category(['parent_id' => $parentId > 0 ? $parentId : null]),
            'parents' => $this->parentOptions(),
        ]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $image = $data['image'] ?? null;
        unset($data['image']);

        $category = $this->storeWithImage($data, $image);

        return redirect()
            ->route($category->parent_id ? 'admin.subcategories.index' : 'admin.categories.index')
            ->with('status', "Catégorie « {$category->name} » créée.");
    }

    public function edit(Category $category): View
    {
        return view('admin.categories.form', [
            'category' => $category,
            'parents' => $this->parentOptions($category),
        ]);
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $data = $request->validated();
        $image = $data['image'] ?? null;
        unset($data['image']);

        if ((int) ($data['parent_id'] ?? 0) === $category->id) {
            return back()
                ->withErrors(['parent_id' => 'Une catégorie ne peut pas être sa propre catégorie parente.'])
                ->withInput();
        }

        $oldImage = $category->image_path;
        $category = $this->updateWithImage($category, $data, $image);

        if ($image && $oldImage && str_starts_with($oldImage, 'categories/') && $oldImage !== $category->image_path) {
            $this->silentlyDeleteManagedFile($oldImage);
        }

        return redirect()
            ->route($category->parent_id ? 'admin.subcategories.index' : 'admin.categories.index')
            ->with('status', "Catégorie « {$category->name} » mise à jour.");
    }

    public function removeImage(Category $category): RedirectResponse
    {
        $image = $category->image_path;

        if (! $image) {
            return back()->with('status', 'Cette catégorie n\'a pas d\'image.');
        }

        $category->forceFill(['image_path' => null])->save();

        $this->silentlyDeleteManagedFile($image);

        return back()->with('status', 'Image supprimée.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        $category->loadCount(['products', 'children']);

        if ($category->products_count > 0) {
            return back()->withErrors([
                'category' => "Impossible de supprimer « {$category->name} » : {$category->products_count} produit(s) associé(s). Reclassez ou supprimez d'abord ces produits.",
            ]);
        }

        if ($category->children_count > 0) {
            return back()->withErrors([
                'category' => "Impossible de supprimer « {$category->name} » : {$category->children_count} sous-catégorie(s) reliée(s). Supprimez ou déplacez d'abord ces sous-catégories.",
            ]);
        }

        $wasChild = (bool) $category->parent_id;
        $category->delete();

        return redirect()
            ->route($wasChild ? 'admin.subcategories.index' : 'admin.categories.index')
            ->with('status', "Catégorie « {$category->name} » supprimée.");
    }

    private function storeWithImage(array $data, $image): Category
    {
        $storedPath = null;

        try {
            return DB::transaction(function () use ($data, $image, &$storedPath) {
                $category = Category::create($data);

                if ($image) {
                    $storedPath = $image->store("categories/{$category->id}", 'public');
                    $category->forceFill(['image_path' => $storedPath])->save();
                }

                return $category;
            });
        } catch (\Throwable $e) {
            if ($storedPath) {
                Storage::disk('public')->delete($storedPath);
            }

            throw $e;
        }
    }

    private function updateWithImage(Category $category, array $data, $image): Category
    {
        $storedPath = null;

        try {
            return DB::transaction(function () use ($category, $data, $image, &$storedPath) {
                if ($image) {
                    $storedPath = $image->store("categories/{$category->id}", 'public');
                    $data['image_path'] = $storedPath;
                }

                $category->update($data);

                return $category;
            });
        } catch (\Throwable $e) {
            if ($storedPath) {
                Storage::disk('public')->delete($storedPath);
            }

            throw $e;
        }
    }

    private function silentlyDeleteManagedFile(string $path): void
    {
        if (! str_starts_with($path, 'categories/')) {
            return;
        }

        try {
            Storage::disk('public')->delete($path);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    private function parentOptions(?Category $except = null)
    {
        return Category::query()
            ->whereNull('parent_id')
            ->when($except?->exists, fn ($q) => $q->where('id', '!=', $except->id))
            ->orderBy('name')
            ->get(['id', 'name']);
    }
}
