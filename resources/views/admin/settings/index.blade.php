@extends('layouts.admin')

@section('title', 'Paramètres — Administration')

@section('content')
    <div class="section-head" style="display: flex; justify-content: space-between; align-items: center; gap: 1rem; flex-wrap: wrap; margin-bottom: 1rem;">
        <h1 class="page-title" style="margin: 0;">Paramètres</h1>
        <span class="badge badge-draft">Héros administrable</span>
    </div>
    <p class="hint" style="margin-bottom: 1.5rem;">Le média d'accueil est administrable. Les autres paramètres reflètent la configuration actuelle et sont en lecture seule.</p>

    <div class="form-panel" style="max-width: none; margin-bottom: 1.5rem;">
        <h2 style="font-size: 1.1rem; margin-bottom: 0.75rem;">Environnement</h2>
        <div class="table-wrap">
            <table class="data">
                <tbody>
                    <tr><th>Environnement</th><td>{{ $environment }}</td></tr>
                    <tr><th>Version Laravel</th><td>{{ $appVersion }}</td></tr>
                    <tr><th>Version PHP</th><td>{{ $phpVersion }}</td></tr>
                    <tr><th>Produits (total / actifs)</th><td>{{ $productsCount }} / {{ $activeProductsCount }}</td></tr>
                    <tr><th>Catégories</th><td>{{ $categoriesCount }}</td></tr>
                    <tr><th>Sous-catégories</th><td>{{ $subcategoriesCount }}</td></tr>
                    <tr><th>Marques</th><td>{{ $brandsCount ?? '—' }}</td></tr>
                    <tr><th>Types de produit</th><td>{{ $typesCount ?? '—' }}</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    @include('admin.settings._hero-media')

    <div class="form-panel" style="max-width: none; margin-bottom: 1.5rem;">
        <h2 style="font-size: 1.1rem; margin-bottom: 0.75rem;">Marques actives affichées sur l'accueil</h2>
        @if ($brands->isNotEmpty())
            <div class="table-wrap">
                <table class="data">
                    <thead><tr><th>Marque</th><th>Logo</th><th>Fichier présent</th></tr></thead>
                    <tbody>
                        @foreach ($brands as $brand)
                            <tr>
                                <td>{{ $brand->name }}</td>
                                <td>{{ $brand->logo_path ?? '— (texte)' }}</td>
                                <td>{{ $brand->logo_path ? ($brand->hasLogo() ? 'Oui' : 'Non') : 'Sans objet' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="hint">Aucune marque active pour le carousel.</p>
        @endif
    </div>

    <div class="form-panel" style="max-width: none; margin-bottom: 1.5rem;">
        <h2 style="font-size: 1.1rem; margin-bottom: 0.75rem;">Showrooms</h2>
        @if ($showrooms->isNotEmpty())
            <div class="table-wrap">
                <table class="data">
                    <thead><tr><th>Nom</th><th>Coordonnées</th><th>Description</th></tr></thead>
                    <tbody>
                        @foreach ($showrooms as $spot)
                            <tr>
                                <td>{{ $spot['name'] ?? '—' }}</td>
                                <td>{{ isset($spot['lat'], $spot['lng']) ? $spot['lat'] . ', ' . $spot['lng'] : '—' }}</td>
                                <td>{{ $spot['card_description'] ?? ($spot['description'] ?? '—') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="hint">Aucun showroom configuré.</p>
        @endif
    </div>

    <div class="form-panel" style="max-width: none;">
        <h2 style="font-size: 1.1rem; margin-bottom: 0.75rem;">Familles actives (accueil)</h2>
        @if ($familles->isNotEmpty())
            <div class="table-wrap">
                <table class="data">
                    <thead><tr><th>Famille</th><th>Image</th><th>Slug catégorie</th></tr></thead>
                    <tbody>
                        @foreach ($familles as $famille)
                            <tr>
                                <td>{{ $famille->name }}</td>
                                <td>{{ $famille->image_path ?? '—' }}</td>
                                <td>{{ $famille->slug }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="hint">Aucune famille active.</p>
        @endif
    </div>
@endsection
