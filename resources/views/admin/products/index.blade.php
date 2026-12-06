@extends('layouts.admin')

@section('title', 'Produits — Administration')

@section('content')
    <div style="display: flex; justify-content: space-between; align-items: center; gap: 1rem; flex-wrap: wrap; margin-bottom: 1rem;">
        <h1 class="page-title" style="margin: 0;">Produits ({{ $products->total() }})</h1>
        <a href="{{ route('admin.products.create') }}" class="btn btn-primary">Nouveau produit</a>
    </div>

    <form action="{{ route('admin.products.index') }}" method="GET" style="display: flex; gap: 0.5rem; flex-wrap: wrap; margin-bottom: 1.25rem;">
        <input type="search" name="q" value="{{ $q }}" placeholder="Nom ou SKU..." aria-label="Recherche" class="form-control" style="max-width: 220px;">
        <select name="status" aria-label="Statut" class="form-control" style="max-width: 150px;">
            <option value="">Tous statuts</option>
            <option value="draft" @selected($status === 'draft')">draft</option>
            <option value="active" @selected($status === 'active')">active</option>
            <option value="archived" @selected($status === 'archived')">archived</option>
        </select>
        <select name="category_id" aria-label="Catégorie" class="form-control" style="max-width: 220px;">
            <option value="">Toutes catégories</option>
            @foreach ($categories as $c)
                <option value="{{ $c->id }}" @selected($categoryId == $c->id)>{{ $c->name }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn btn-primary">Filtrer</button>
        @if ($q !== '' || $status !== '' || $categoryId)
            <a href="{{ route('admin.products.index') }}" class="btn btn-outline">Réinitialiser</a>
        @endif
    </form>

    <div class="table-wrap">
        <table class="data">
            <thead>
                <tr>
                    <th>Image</th>
                    <th>Nom / SKU</th>
                    <th>Catégorie</th>
                    <th>Marque</th>
                    <th>Stock</th>
                    <th>Statut</th>
                    <th>Visibilité</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($products as $product)
                    <tr>
                        <td>
                            @if ($product->primaryImage)
                                <img class="thumb" src="{{ $product->primaryImage->url }}" alt="">
                            @else
                                <span class="hint">—</span>
                            @endif
                        </td>
                        <td>
                            {{ $product->name }}<br>
                            <span class="hint">{{ $product->sku }}</span>
                        </td>
                        <td>{{ $product->category->name ?? '—' }}</td>
                        <td>
                            @if ($brandsEnabled && $product->brand)
                                <span style="display: inline-flex; align-items: center; gap: 0.4rem;">
                                    @if ($product->brand->logoUrl())
                                        <img class="thumb" src="{{ $product->brand->logoUrl() }}" alt="Logo {{ $product->brand->name }}" style="object-fit: contain; width: 32px; height: 32px;">
                                    @endif
                                    {{ $product->brand->name }}
                                </span>
                            @else
                                <span class="hint">—</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge {{ $product->stock > 0 ? 'badge-stock-ok' : 'badge-stock-low' }}">{{ $product->stock }}</span>
                        </td>
                        <td><span class="badge badge-{{ $product->status }}">{{ $product->status }}</span></td>
                        <td><span class="badge {{ $product->is_visible ? 'badge-active' : 'badge-inactive' }}">{{ $product->is_visible ? 'visible' : 'masqué' }}</span></td>
                        <td class="admin-actions">
                            <a href="{{ route('admin.products.edit', $product) }}" class="btn btn-outline btn-sm">Modifier</a>
                            <form action="{{ route('admin.products.visibility', $product) }}" method="POST" style="display: inline;">
                                @csrf
                                <button type="submit" class="btn btn-outline btn-sm">{{ $product->is_visible ? 'Masquer' : 'Réafficher' }}</button>
                            </form>
                            <form action="{{ route('admin.products.destroy', $product) }}" method="POST" style="display: inline;" onsubmit="return confirm('Supprimer définitivement ce produit ?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-sm">Supprimer</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9">Aucun produit trouvé.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $products->links() }}
@endsection
