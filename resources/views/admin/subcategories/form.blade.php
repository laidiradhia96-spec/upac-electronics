@extends('layouts.admin')

@section('title', "Nouvelle sous-catégorie de {$parent->name}")

@section('content')
    <nav class="hint breadcrumb" aria-label="Fil d'Ariane" style="margin-bottom: 0.5rem;">
        <a href="{{ route('admin.subcategories.index') }}">Sous-catégories</a>
        &rsaquo; Nouvelle sous-catégorie
    </nav>

    <h1 class="page-title">Nouvelle sous-catégorie de {{ $parent->name }}</h1>

    <div class="form-panel">
        <form action="{{ route('admin.categories.store') }}" method="POST">
            @csrf
            <input type="hidden" name="parent_id" value="{{ $parent->id }}">

            <p class="hint" style="display: block; margin-bottom: 1.25rem;">
                Catégorie parente : <strong>{{ $parent->name }}</strong> (catégorie racine)
            </p>

            <div class="form-group">
                <label for="name">Nom *</label>
                <input type="text" id="name" name="name" value="{{ old('name') }}" required maxlength="255" class="form-control" autofocus>
            </div>

            <div class="form-group">
                <label for="slug">Slug</label>
                <input type="text" id="slug" name="slug" value="{{ old('slug') }}" maxlength="255" class="form-control">
                <p class="hint">Laisser vide pour générer depuis le nom. Format : mot-mot-mot (minuscules et tirets).</p>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="display_order">Ordre d'affichage *</label>
                    <input type="number" id="display_order" name="display_order" value="{{ old('display_order', 0) }}" required min="0" class="form-control">
                </div>
                <div class="form-group">
                    <label for="status">Statut *</label>
                    <select id="status" name="status" class="form-control">
                        <option value="active" @selected(old('status', 'active') === 'active')>active</option>
                        <option value="inactive" @selected(old('status', 'active') === 'inactive')>inactive</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label for="description">Description</label>
                <textarea id="description" name="description" rows="4" maxlength="5000" class="form-control">{{ old('description') }}</textarea>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Créer la sous-catégorie</button>
                <a href="{{ route('admin.subcategories.index') }}" class="btn btn-outline">Annuler</a>
            </div>
        </form>
    </div>
@endsection
