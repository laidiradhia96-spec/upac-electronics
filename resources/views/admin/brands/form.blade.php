@extends('layouts.admin')

@section('title', $brand->exists ? 'Modifier la marque' : 'Nouvelle marque')

@section('content')
    <h1 class="page-title">{{ $brand->exists ? "Modifier : {$brand->name}" : 'Nouvelle marque' }}</h1>

    <div class="form-panel" style="max-width: 720px;">
        <form action="{{ $brand->exists ? route('admin.brands.update', $brand) : route('admin.brands.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            @if ($brand->exists)
                @method('PUT')
            @endif

            @if ($brand->exists)
                <div class="form-group">
                    <span class="hint" style="display: block; margin-bottom: 0.5rem;">Logo actuel</span>
                    @if ($brand->logoUrl())
                        <img src="{{ $brand->logoUrl() }}" alt="Logo {{ $brand->name }}" style="height: 72px; max-width: 240px; object-fit: contain; background: var(--upac-gray); border-radius: var(--upac-radius); padding: 0.35rem;">
                    @else
                        <p class="hint">Aucun logo (la marque s'affiche sans visuel).</p>
                    @endif
                    @if (($brand->products_count ?? 0) > 0)
                        <p class="hint">{{ $brand->products_count }} produit(s) associé(s).</p>
                    @endif
                </div>
            @endif

            <div class="form-group">
                <label for="logo">{{ $brand->exists ? 'Remplacer le logo' : 'Logo' }}</label>
                <input type="file" id="logo" name="logo" accept="image/jpeg,image/png,image/webp" class="form-control">
                <p class="hint">JPG, PNG ou WEBP — 2 Mo max — 4000 × 4000 px max. Le logo existant est conservé tant que le nouveau n'est pas enregistré.</p>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="name">Nom *</label>
                    <input type="text" id="name" name="name" value="{{ old('name', $brand->name) }}" required maxlength="255" class="form-control">
                </div>
                <div class="form-group">
                    <label for="slug">Slug</label>
                    <input type="text" id="slug" name="slug" value="{{ old('slug', $brand->slug) }}" maxlength="255" class="form-control">
                    <p class="hint">Laisser vide pour générer depuis le nom.</p>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="status">Statut *</label>
                    <select id="status" name="status" class="form-control">
                        <option value="active" @selected(old('status', $brand->status ?? 'active') === 'active')>active</option>
                        <option value="inactive" @selected(old('status', $brand->status ?? 'active') === 'inactive')>inactive</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="display_order">Ordre d'affichage *</label>
                    <input type="number" id="display_order" name="display_order" value="{{ old('display_order', $brand->display_order ?? 0) }}" required min="0" step="1" class="form-control">
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">{{ $brand->exists ? 'Enregistrer' : 'Créer' }}</button>
                <a href="{{ route('admin.brands.index') }}" class="btn btn-outline">Annuler</a>
            </div>
        </form>
    </div>

    @if ($brand->exists && $brand->logo_path)
        <form action="{{ route('admin.brands.removeLogo', $brand) }}" method="POST"
              onsubmit="return confirm('Retirer le logo de la marque « {{ $brand->name }} » ?');">
            @csrf
            <button type="submit" class="btn btn-outline btn-sm">Retirer le logo</button>
        </form>
    @endif
@endsection
