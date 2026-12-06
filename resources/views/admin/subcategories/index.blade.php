@extends('layouts.admin')

@section('title', 'Sous-catégories — Administration')

@section('content')
    <div style="display: flex; justify-content: space-between; align-items: center; gap: 1rem; flex-wrap: wrap; margin-bottom: 1rem;">
        <h1 class="page-title" style="margin: 0;">Sous-catégories ({{ $subcategoriesCount }})</h1>
    </div>

    @forelse ($roots as $root)
        <section class="form-panel" style="max-width: none; margin-bottom: 1.25rem; padding: 1rem 1.25rem;">
            <div style="display: flex; justify-content: space-between; align-items: center; gap: 1rem; flex-wrap: wrap; margin-bottom: 0.75rem;">
                <div>
                    <h2 style="font-size: 1.05rem; margin: 0;">{{ $root->name }}</h2>
                    <span class="hint">{{ $root->children->count() }} sous-catégorie(s)</span>
                </div>
                <a href="{{ route('admin.subcategories.create', ['parent' => $root->id]) }}" class="btn btn-primary btn-sm">Ajouter une sous-catégorie</a>
            </div>

            @if ($root->children->isNotEmpty())
                <div class="table-wrap" style="margin: 0;">
                    <table class="data">
                        <thead>
                            <tr>
                                <th>Nom</th>
                                <th>Slug</th>
                                <th>Produits</th>
                                <th>Statut</th>
                                <th>Ordre</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($root->children as $subcategory)
                                <tr>
                                    <td>{{ $subcategory->name }}</td>
                                    <td>{{ $subcategory->slug }}</td>
                                    <td>{{ $subcategory->products_count }}</td>
                                    <td><span class="badge badge-{{ $subcategory->status }}">{{ $subcategory->status }}</span></td>
                                    <td>{{ $subcategory->display_order }}</td>
                                    <td class="admin-actions">
                                        <a href="{{ route('admin.categories.edit', $subcategory) }}" class="btn btn-outline btn-sm">Modifier</a>
                                        @if ($subcategory->products_count > 0 || $subcategory->children_count > 0)
                                            <span class="hint" title="Suppression bloquée : {{ $subcategory->products_count }} produit(s) et {{ $subcategory->children_count }} sous-catégorie(s) associée(s).">Suppression bloquée</span>
                                        @else
                                            <form action="{{ route('admin.categories.destroy', $subcategory) }}" method="POST"
                                                  onsubmit="return confirm('Supprimer la sous-catégorie « {{ $subcategory->name }} » ?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger btn-sm">Supprimer</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="hint" style="margin: 0;">Aucune sous-catégorie pour « {{ $root->name }} ».</p>
            @endif
        </section>
    @empty
        <div class="form-panel">
            <p class="hint">Aucune catégorie principale. Créez d'abord une catégorie racine.</p>
            <a href="{{ route('admin.categories.create') }}" class="btn btn-primary">Nouvelle catégorie</a>
        </div>
    @endforelse
@endsection
