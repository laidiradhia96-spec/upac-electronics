@extends('layouts.admin')

@section('title', 'Marques — Administration')

@section('content')
    <div style="display: flex; justify-content: space-between; align-items: center; gap: 1rem; flex-wrap: wrap; margin-bottom: 1rem;">
        <h1 class="page-title" style="margin: 0;">Marques ({{ $brands->count() }})</h1>
        @if ($enabled)
            <a href="{{ route('admin.brands.create') }}" class="btn btn-primary">Nouvelle marque</a>
        @endif
    </div>

    @if (! $enabled)
        <div class="form-panel">
            <p class="hint">Le module Marques n'est pas disponible sur cette base de données : les migrations Marques n'y sont pas appliquées. Aucun affichage ni enregistrement n'est possible tant que la base n'est pas migrée.</p>
        </div>
    @else
        <div class="table-wrap">
            <table class="data">
                <thead>
                    <tr>
                        <th>Logo</th>
                        <th>Nom</th>
                        <th>Slug</th>
                        <th>Statut</th>
                        <th>Ordre</th>
                        <th>Produits</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($brands as $brand)
                        <tr>
                            <td>
                                @if ($brand->logoUrl())
                                    <img class="thumb" src="{{ $brand->logoUrl() }}" alt="Logo {{ $brand->name }}" style="object-fit: contain;">
                                @else
                                    <span class="hint">—</span>
                                @endif
                            </td>
                            <td>{{ $brand->name }}</td>
                            <td>{{ $brand->slug }}</td>
                            <td><span class="badge badge-{{ $brand->status }}">{{ $brand->status }}</span></td>
                            <td>{{ $brand->display_order }}</td>
                            <td>{{ $brand->products_count }}</td>
                            <td class="admin-actions">
                                <a href="{{ route('admin.brands.edit', $brand) }}" class="btn btn-outline btn-sm">Modifier</a>
                                @if ($brand->products_count > 0)
                                    <span class="hint" title="Impossible de supprimer : des produits sont associés.">Suppression bloquée</span>
                                @else
                                    <form action="{{ route('admin.brands.destroy', $brand) }}" method="POST"
                                          onsubmit="return confirm('Supprimer définitivement la marque « {{ $brand->name }} » ?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm">Supprimer</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7">Aucune marque enregistrée. Créez la première.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif
@endsection
