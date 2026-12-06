@extends('layouts.admin')

@section('title', $category->exists ? 'Modifier la catégorie' : 'Nouvelle catégorie')

@section('content')
    <h1 class="page-title">{{ $category->exists ? "Modifier : {$category->name}" : 'Nouvelle catégorie' }}</h1>

    <div class="form-panel">
        <form action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            @if ($category->exists)
                @method('PUT')
            @endif

            <div class="form-group">
                <label for="name">Nom *</label>
                <input type="text" id="name" name="name" value="{{ old('name', $category->name) }}" required maxlength="255" class="form-control">
            </div>

            <div class="form-group">
                <label for="slug">Slug</label>
                <input type="text" id="slug" name="slug" value="{{ old('slug', $category->slug) }}" maxlength="255" class="form-control">
                <p class="hint">Laisser vide pour générer automatiquement depuis le nom. Format : mot-mot (minuscules).</p>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="parent_id">Catégorie parente</label>
                    <select id="parent_id" name="parent_id" class="form-control">
                        <option value="">— Aucune (catégorie racine) —</option>
                        @foreach ($parents as $parent)
                            <option value="{{ $parent->id }}" @selected(old('parent_id', $category->parent_id) == $parent->id)>{{ $parent->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label for="display_order">Ordre d'affichage *</label>
                    <input type="number" id="display_order" name="display_order" value="{{ old('display_order', $category->display_order ?? 0) }}" required min="0" class="form-control">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="status">Statut *</label>
                    <select id="status" name="status" class="form-control">
                        <option value="active" @selected(old('status', $category->status ?? 'active') === 'active')">active</option>
                        <option value="inactive" @selected(old('status', $category->status) === 'inactive')">inactive</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label for="description">Description</label>
                <textarea id="description" name="description" rows="4" maxlength="5000" class="form-control">{{ old('description', $category->description) }}</textarea>
            </div>

            @if ($category->exists)
                <div class="form-group">
                    <span class="hint" style="display: block; margin-bottom: 0.5rem;">Image actuelle</span>
                    @if ($category->hasImage())
                        <img src="{{ $category->imageUrl() }}" alt="{{ $category->name }}" style="height: 120px; max-width: 240px; object-fit: cover; background: var(--upac-gray); border-radius: var(--upac-radius);">
                    @else
                        <p class="hint">Aucune image (la famille s'affiche avec une illustration de remplacement).</p>
                    @endif
                </div>
            @endif

            <div class="form-group">
                <label for="image">{{ $category->exists ? 'Remplacer l\'image' : 'Image de la famille' }}</label>
                <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp" class="form-control">
                <p class="hint">JPG, PNG ou WEBP — 2 Mo max — 4000 × 4000 px max. L'image existante est conservée tant que la nouvelle n'est pas enregistrée.</p>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">{{ $category->exists ? 'Enregistrer' : 'Créer' }}</button>
                <a href="{{ route('admin.categories.index') }}" class="btn btn-outline">Annuler</a>
            </div>
        </form>
    </div>

    @if ($category->exists && $category->image_path)
        <form action="{{ route('admin.categories.removeImage', $category) }}" method="POST"
              onsubmit="return confirm('Retirer l\'image de la catégorie « {{ $category->name }} » ?');">
            @csrf
            <button type="submit" class="btn btn-outline btn-sm">Retirer l'image</button>
        </form>
    @endif
@endsection
