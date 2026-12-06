@extends('layouts.base')

@section('title', 'Comparateur de produits — UPAC Electronics')
@section('meta_description', 'Comparez jusqu’à quatre produits UPAC Electronics selon leurs caractéristiques réellement renseignées.')

@section('content')
<section class="compare-page" data-compare-page="1" data-compare-max="{{ \App\Support\CompareSelection::MAX_PRODUCTS }}">
    <nav class="breadcrumb" aria-label="Fil d'Ariane" data-site-reveal="fade">
        <ol>
            <li><a href="{{ route('home') }}">Accueil</a></li>
            <li><a href="{{ route('catalog.index') }}">Catalogue</a></li>
            <li><span aria-current="page">Comparateur</span></li>
        </ol>
    </nav>

    <header class="catalog-head" data-site-reveal>
        <p class="kicker">Comparateur UPAC</p>
        <h1 class="page-title">Comparateur de produits</h1>
        <p class="page-sub">Sélectionnez deux à quatre produits pour comparer leurs caractéristiques réellement renseignées.</p>
    </header>

    @if ($unavailableSlugs !== [])
        <div class="alert alert-info" role="status" data-site-reveal>
            Certains produits sélectionnés ne sont plus disponibles et ont été retirés de la comparaison.
        </div>
    @endif

    @if ($products->isEmpty())
        <div class="compare-empty" data-site-reveal>
            <h2>Aucun produit à comparer</h2>
            <p>Ajoutez des produits depuis le catalogue ou une fiche produit, puis revenez ici.</p>
            <a class="btn btn-primary" href="{{ route('catalog.index') }}">Retour au catalogue</a>
        </div>
    @elseif ($products->count() < 2)
        <div class="compare-empty" data-site-reveal>
            <h2>Il manque un produit</h2>
            <p>Sélectionnez au moins deux produits pour lancer la comparaison.</p>
            <div class="compare-options">
                <a class="btn btn-primary" href="{{ route('catalog.index') }}">Continuer le catalogue</a>
                <a class="btn btn-outline" href="{{ route('compare.index', ['vider' => 1]) }}">Vider la sélection</a>
            </div>
        </div>
    @elseif (! $compatible)
        <div class="compare-empty" data-site-reveal>
            <h2>Comparaison impossible</h2>
            <p>Les produits sélectionnés n’appartiennent pas à la même famille. Pour éviter une comparaison trompeuse, choisissez des produits du même rayon.</p>
            <ul class="compare-incompatible-list">
                @foreach ($products as $product)
                    <li>
                        <strong>{{ $product->name }}</strong>
                        @if ($product->category)
                            <span>— {{ $product->category->parent?->name ? $product->category->parent->name . ' › ' . $product->category->name : $product->category->name }}</span>
                        @endif
                        <a class="btn btn-outline btn-sm" data-compare-remove="{{ $product->slug }}" href="{{ route('compare.index', ['produits' => array_values(array_diff($slugs, [$product->slug]))]) }}">Retirer</a>
                    </li>
                @endforeach
            </ul>
            <a class="btn btn-outline" href="{{ route('compare.index', ['vider' => 1]) }}">Vider la sélection</a>
        </div>
    @else
        <div class="compare-options" data-site-reveal>
            <label class="checkbox">
                <input type="checkbox" id="compare-diff-only">
                Afficher uniquement les différences
            </label>
            <a class="btn btn-outline btn-sm" id="compare-clear-page" href="{{ route('compare.index', ['vider' => 1]) }}">Vider la sélection</a>
        </div>

        @if ($rows === [])
            <div class="alert alert-info" role="status" data-site-reveal>
                Aucune caractéristique technique n’est renseignée pour ces produits. Vous pouvez tout de même comparer leur marque, leur rayon et leurs badges.
            </div>
        @endif

        <div class="table-wrap compare-table-wrap" data-site-reveal>
            <table class="data compare-table">
                <caption>Caractéristiques comparées</caption>
                <thead>
                    <tr>
                        <th scope="col" class="compare-label-col">Caractéristique</th>
                        @foreach ($products as $product)
                            <th scope="col" class="compare-product-col">
                                <div class="compare-product">
                                    @if ($product->primaryImage)
                                        <img class="thumb" src="{{ $product->primaryImage->url }}" alt="{{ $product->primaryImage->alt ?: $product->name }}" loading="lazy" width="{{ $product->primaryImage->width }}" height="{{ $product->primaryImage->height }}">
                                    @else
                                        <div class="plate" aria-hidden="true"><span>UPAC</span></div>
                                    @endif
                                    <h2><a href="{{ route('catalog.show', $product->slug) }}">{{ $product->name }}</a></h2>
                                    @if (filled($product->sku))
                                        <p class="card-sku">Réf. : {{ $product->sku }}</p>
                                    @endif
                                    @if ($product->relationLoaded('brand') && $product->brand)
                                        <p class="card-sku">Marque : {{ $product->brand->name }}</p>
                                    @endif
                                    @if ($product->category)
                                        <p class="card-sku">Rayon : {{ $product->category->parent?->name ? $product->category->parent->name . ' › ' . $product->category->name : $product->category->name }}</p>
                                    @endif
                                    <div class="badge-set">
                                        @include('partials.site.product-badge', ['product' => $product])
                                    </div>
                                    <div class="compare-product-actions">
                                        <a class="btn btn-outline btn-sm" href="{{ route('catalog.show', $product->slug) }}">Voir le produit</a>
                                        <a class="btn btn-outline btn-sm compare-remove" data-compare-remove="{{ $product->slug }}" href="{{ route('compare.index', ['produits' => array_values(array_diff($slugs, [$product->slug]))]) }}">Retirer de la comparaison</a>
                                    </div>
                                </div>
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr data-differs="{{ $row['differs'] ? '1' : '0' }}" @class(['is-different' => $row['differs']])>
                            <th scope="row">{{ $row['label'] }}</th>
                            @foreach ($products as $product)
                                <td data-product="{{ $product->name }}">{{ $row['values'][$product->id] ?? 'Non renseigné' }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
@endsection
