<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BrandRequest;
use App\Models\Brand;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class BrandController extends Controller
{
    public function index(): View
    {
        if (! $this->enabled()) {
            return view('admin.brands.index', [
                'enabled' => false,
                'brands' => collect(),
            ]);
        }

        $brands = Brand::query()
            ->select('id', 'name', 'slug', 'logo_path', 'status', 'display_order')
            ->withCount('products')
            ->orderBy('display_order')
            ->orderBy('name')
            ->get();

        return view('admin.brands.index', [
            'enabled' => true,
            'brands' => $brands,
        ]);
    }

    public function create(): View
    {
        abort_unless($this->enabled(), 503, 'Module Marques indisponible sur cette base.');

        return view('admin.brands.form', ['brand' => new Brand(['status' => 'active', 'display_order' => 0])]);
    }

    public function store(BrandRequest $request): RedirectResponse
    {
        abort_unless($this->enabled(), 503, 'Module Marques indisponible sur cette base.');

        $data = $request->validated();
        $logo = $data['logo'] ?? null;
        unset($data['logo']);

        $brand = $this->storeWithLogo($data, $logo);

        return redirect()
            ->route('admin.brands.edit', $brand)
            ->with('status', "Marque « {$brand->name} » créée.");
    }

    public function edit(Brand $brand): View
    {
        abort_unless($this->enabled(), 503, 'Module Marques indisponible sur cette base.');

        $brand->loadCount('products');

        return view('admin.brands.form', ['brand' => $brand]);
    }

    public function update(BrandRequest $request, Brand $brand): RedirectResponse
    {
        abort_unless($this->enabled(), 503, 'Module Marques indisponible sur cette base.');

        $data = $request->validated();
        $logo = $data['logo'] ?? null;
        unset($data['logo']);
        $oldLogo = $brand->logo_path;

        $brand = $this->updateWithLogo($brand, $data, $logo);

        if ($logo && $oldLogo && str_starts_with($oldLogo, 'brands/') && $oldLogo !== $brand->logo_path) {
            $this->silentlyDeleteManagedFile($oldLogo);
        }

        return redirect()
            ->route('admin.brands.edit', $brand)
            ->with('status', "Marque « {$brand->name} » mise à jour.");
    }

    public function destroy(Brand $brand): RedirectResponse
    {
        abort_unless($this->enabled(), 503, 'Module Marques indisponible sur cette base.');

        if ($brand->products()->exists()) {
            return back()->withErrors([
                'brand' => "Impossible de supprimer « {$brand->name} » : des produits y sont associés.",
            ]);
        }

        $logo = $brand->logo_path;

        try {
            $brand->delete();
        } catch (QueryException $e) {
            return back()->withErrors([
                'brand' => "Impossible de supprimer « {$brand->name} » : des produits y sont associés.",
            ]);
        }

        if ($logo) {
            $this->silentlyDeleteManagedFile($logo);
        }

        return redirect()
            ->route('admin.brands.index')
            ->with('status', "Marque « {$brand->name} » supprimée.");
    }

    public function removeLogo(Brand $brand): RedirectResponse
    {
        abort_unless($this->enabled(), 503, 'Module Marques indisponible sur cette base.');

        $logo = $brand->logo_path;

        if (! $logo) {
            return back()->with('status', 'Cette marque n\'a pas de logo.');
        }

        $brand->forceFill(['logo_path' => null])->save();

        $this->silentlyDeleteManagedFile($logo);

        return back()->with('status', 'Logo supprimé.');
    }

    private function storeWithLogo(array $data, $logo): Brand
    {
        $storedPath = null;

        try {
            return DB::transaction(function () use ($data, $logo, &$storedPath) {
                $brand = Brand::create($data);

                if ($logo) {
                    $storedPath = $logo->store("brands/{$brand->id}", 'public');
                    $brand->forceFill(['logo_path' => $storedPath])->save();
                }

                return $brand;
            });
        } catch (\Throwable $e) {
            if ($storedPath) {
                Storage::disk('public')->delete($storedPath);
            }

            throw $e;
        }
    }

    private function updateWithLogo(Brand $brand, array $data, $logo): Brand
    {
        $storedPath = null;

        try {
            return DB::transaction(function () use ($brand, $data, $logo, &$storedPath) {
                if ($logo) {
                    $storedPath = $logo->store("brands/{$brand->id}", 'public');
                    $data['logo_path'] = $storedPath;
                }

                $brand->update($data);

                return $brand;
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
        if (! str_starts_with($path, 'brands/')) {
            return;
        }

        try {
            Storage::disk('public')->delete($path);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    private function enabled(): bool
    {
        return Schema::hasTable('brands') && Schema::hasColumn('products', 'brand_id');
    }
}