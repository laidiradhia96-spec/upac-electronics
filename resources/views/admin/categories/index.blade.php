@extends('layouts.admin')

@section('title', 'Catégories — Administration')

@section('content')
    <div style="display: flex; justify-content: space-between; align-items: center; gap: 1rem; flex-wrap: wrap; margin-bottom: 1rem;">
        <h1 class="page-title" style="margin: 0;">Catégories ({{ $categories->count() }})</h1>
        <a href="{{ route('admin.categories.create') }}" class="btn btn-primary">Nouvelle catégorie</a>
    </div>

    <div class="table-wrap">
        <table class="data">
            <thead>
                <tr>
                    <th>Nom</th>
                    <th>Slug</th>
                    <th>Produits</th>
                    <th>Sous-catégories</th>
                    <th>Statut</th>
                    <th>Ordre</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($categories as $category)
                    <tr>
                        <td>{{ $category->name }}</td>
                        <td>{{ $category->slug }}</td>
                        <td>{{ $category->products_count }}</td>
                        <td>{{ $category->children_count }}</td>
                        <td><span class="badge badge-{{ $category->status }}">{{ $category->status }}</span></td>
                        <td>{{ $category->display_order }}</td>
                        <td class="admin-actions">
                            <a href="{{ route('admin.categories.edit', $category) }}" class="btn btn-outline btn-sm">Modifier</a>
                            @if (is_null($category->parent_id))
                                <a href="{{ route('admin.subcategories.create', ['parent' => $category->id]) }}" class="btn btn-outline btn-sm" title="Ajouter une sous-catégorie de {{ $category->name }}">+ Sous-catégorie</a>
                            @endif
                            @if ($category->products_count > 0 || $category->children_count > 0)
                                <span class="hint" title="Suppression bloquée : {{ $category->products_count }} produit(s) et {{ $category->children_count }} sous-catégorie(s) associée(s).">Supprimer bloqué</span>
                            @else
                                <form action="{{ route('admin.categories.destroy', $category) }}" method="POST"
                                      onsubmit="return confirm('Supprimer « {{ $category->name }} » ?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm">Supprimer</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7">Aucune catégorie. Créez la première.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
