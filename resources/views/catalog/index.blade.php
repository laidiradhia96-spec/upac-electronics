@extends('layouts.base')

@section('title', ($category ? $category->name : 'Catalogue') . ' — UPAC Electronics')

@push('head')
    <link rel="stylesheet" href="{{ asset('css/catalog-navbar.css') }}?v={{ filemtime(public_path('css/catalog-navbar.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/catalog-title-harmony.css') }}?v={{ filemtime(public_path('css/catalog-title-harmony.css')) }}">
@endpush

@php
    $categorySlug = $category?->slug ?? request('category', '');
    $subSlug = $subcategory?->slug ?? request('sub', '');

    $filterUrl = function (array $overrides = []) use ($q, $categorySlug, $subSlug, $sort, $availability) {
        $params = [
            'q' => $q !== '' ? $q : null,
            'category' => $categorySlug !== '' ? $categorySlug : null,
            'sub' => $subSlug !== '' ? $subSlug : null,
            'sort' => $sort !== 'newest' ? $sort : null,
            'availability' => $availability !== '' ? $availability : null,
        ];
        foreach ($overrides as $key => $value) {
            $params[$key] = $value;
        }
        $params = array_filter($params, fn ($value) => $value !== null && $value !== '');

        return route('catalog.index') . ($params ? '?' . http_build_query($params) : '');
    };

    $sortLabels = [
        'relevance' => 'Pertinence',
        'newest' => 'Nouveautés',
    ];
@endphp

@section('content')
    <nav class="breadcrumb" aria-label="Fil d'Ariane" data-site-reveal="fade">
        <ol>
            <li><a href="{{ route('home') }}">Accueil</a></li>
            @if ($category)
                <li><a href="{{ route('catalog.index') }}">Catalogue</a></li>
                @if ($subcategory)
                    <li><a href="{{ $filterUrl(['sub' => null]) }}">{{ $category->name }}</a></li>
                    <li><span aria-current="page">{{ $subcategory->name }}</span></li>
                @else
                    <li><span aria-current="page">{{ $category->name }}</span></li>
                @endif
            @elseif (mb_strlen($q) >= 2)
                <li><a href="{{ route('catalog.index') }}">Catalogue</a></li>
                <li><span aria-current="page">Recherche : « {{ $q }} »</span></li>
            @else
                <li><span aria-current="page">Catalogue</span></li>
            @endif
        </ol>
    </nav>

    <header class="catalog-head" data-site-reveal>
        <h1 class="page-title catalog-title-harmonized">
            @if ($subcategory)
                {{ $subcategory->name }}
            @elseif ($category)
                {{ $category->name }}
            @elseif (mb_strlen($q) >= 2)
                Résultats pour « {{ $q }} »
            @else
                Catalogue
            @endif
        </h1>
    </header>

    <div class="catalog-layout">
        <aside class="catalog-sidebar" aria-label="Filtres du catalogue" data-site-reveal data-site-reveal-delay="80">
            <details class="catalog-filters" open>
                <summary>
                    <span>Filtres</span>
                    <span class="filters-summary-hint">Catégories, disponibilité</span>
                </summary>
                <div class="catalog-filters-body">
                    <div class="filter-block">
                        <h2 class="filter-block-title">Catégorie</h2>
                        <ul class="filter-list">
                            <li>
                                <a class="filter-link{{ $categorySlug === '' ? ' is-active' : '' }}" href="{{ $filterUrl(['category' => null, 'sub' => null]) }}" @if ($categorySlug === '') aria-current="true" @endif>
                                    <span>Tous les produits</span>
                                </a>
                            </li>
                            @foreach ($categories as $cat)
                                <li>
                                    <a class="filter-link{{ $category?->is($cat) ? ' is-active' : '' }}" href="{{ $filterUrl(['category' => $cat->slug, 'sub' => null]) }}" @if ($category?->is($cat) && ! $subcategory) aria-current="true" @endif>
                                        <span>{{ $cat->name }}</span>
                                        <span class="filter-count">{{ $categoryCounts[$cat->id] ?? 0 }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    @if ($category && $subcategories->isNotEmpty())
                        <div class="filter-block">
                            <h2 class="filter-block-title">Sous-catégorie</h2>
                            <ul class="filter-list">
                                <li>
                                    <a class="filter-link{{ $subcategory === null ? ' is-active' : '' }}" href="{{ $filterUrl(['sub' => null]) }}" @if ($subcategory === null) aria-current="true" @endif>
                                        <span>Toutes — {{ $category->name }}</span>
                                        <span class="filter-count">{{ $categoryCounts[$category->id] ?? 0 }}</span>
                                    </a>
                                </li>
                                @foreach ($subcategories as $sub)
                                    <li>
                                        <a class="filter-link{{ $subcategory?->is($sub) ? ' is-active' : '' }}" href="{{ $filterUrl(['sub' => $sub->slug]) }}" @if ($subcategory?->is($sub)) aria-current="true" @endif>
                                            <span>{{ $sub->name }}</span>
                                            <span class="filter-count">{{ $subcategoryCounts[$sub->id] ?? 0 }}</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if ($inStockCount > 0 || $availability === 'in_stock')
                        <div class="filter-block">
                            <h2 class="filter-block-title">Disponibilité</h2>
                            <ul class="filter-list">
                                <li>
                                    @if ($availability === 'in_stock')
                                        <a class="filter-link is-active" href="{{ $filterUrl(['availability' => null]) }}" aria-current="true">
                                            <span>En stock uniquement</span>
                                            <span class="filter-count">{{ $inStockCount }}</span>
                                        </a>
                                    @else
                                        <a class="filter-link" href="{{ $filterUrl(['availability' => 'in_stock']) }}">
                                            <span>En stock uniquement</span>
                                            <span class="filter-count">{{ $inStockCount }}</span>
                                        </a>
                                    @endif
                                </li>
                            </ul>
                        </div>
                    @endif

                    @if ($filtersActive)
                        <a class="btn btn-outline filter-reset" href="{{ route('catalog.index') }}">Réinitialiser les filtres</a>
                    @endif
                </div>
            </details>
            <script>
                (function () {
                    var panel = document.querySelector('.catalog-filters');
                    if (panel && window.innerWidth < 992) { panel.removeAttribute('open'); }
                })();
            </script>
        </aside>

        <div class="catalog-main">
            @if ($q !== '' || $category || $availability !== '')
                <div class="filter-chips" aria-label="Filtres actifs">
                    @if ($q !== '')
                        <span class="filter-chip">Recherche : « {{ $q }} » <a href="{{ $filterUrl(['q' => null]) }}" aria-label="Retirer la recherche">&times;</a></span>
                    @endif
                    @if ($category)
                        <span class="filter-chip">{{ $category->name }} <a href="{{ $filterUrl(['category' => null, 'sub' => null]) }}" aria-label="Retirer la catégorie">&times;</a></span>
                    @endif
                    @if ($subcategory)
                        <span class="filter-chip">{{ $subcategory->name }} <a href="{{ $filterUrl(['sub' => null]) }}" aria-label="Retirer la sous-catégorie">&times;</a></span>
                    @endif
                    @if ($availability === 'in_stock')
                        <span class="filter-chip">En stock <a href="{{ $filterUrl(['availability' => null]) }}" aria-label="Retirer le filtre disponibilité">&times;</a></span>
                    @endif
                </div>
            @endif

            <div class="catalog-toolbar" data-site-reveal data-site-reveal-delay="80">
                <p class="catalog-results" role="status"><strong>{{ $products->total() }}</strong> produit(s) affiché(s)</p>
                <form action="{{ route('catalog.index') }}" method="GET" class="catalog-sort" role="search">
                    @if ($q !== '')<input type="hidden" name="q" value="{{ $q }}">@endif
                    @if ($categorySlug)<input type="hidden" name="category" value="{{ $categorySlug }}">@endif
                    @if ($subSlug)<input type="hidden" name="sub" value="{{ $subSlug }}">@endif
                    @if ($availability)<input type="hidden" name="availability" value="{{ $availability }}">@endif
                    <label for="catalog-sort">Trier par</label>
                    <select id="catalog-sort" name="sort" class="form-control" onchange="this.form.submit()">
                        <option value="relevance" @selected($sort === 'relevance')>Pertinence</option>
                        <option value="newest" @selected($sort === 'newest')>Nouveautés</option>
                    </select>
                    <noscript><button type="submit" class="btn btn-primary btn-sm">Appliquer</button></noscript>
                </form>
            </div>

            @if ($products->isNotEmpty())
                <div class="catalog-grid" data-site-stagger="70">
                    @foreach ($products as $product)
                        @include('partials.site.product-card', ['product' => $product])
                    @endforeach
                </div>
                {{ $products->links() }}
            @elseif ($filtersActive)
                @include('partials.site.empty', [
                    'title' => 'Aucun produit ne correspond',
                    'message' => 'Aucun produit ne correspond à vos critères. Modifiez les filtres ou réinitialisez-les pour voir tout le catalogue.',
                    'ctaHref' => route('catalog.index'),
                    'ctaLabel' => 'Réinitialiser les filtres',
                ])
            @else
                @include('partials.site.empty', [
                    'title' => 'Le catalogue est en cours de préparation',
                    'message' => 'Les produits UPAC Electronics seront bientôt visibles ici. Revenez très prochainement pour découvrir notre sélection d\'électroménager.',
                    'ctaHref' => route('home'),
                    'ctaLabel' => 'Retour à l\'accueil',
                ])
            @endif
        </div>
    </div>
@endsection
