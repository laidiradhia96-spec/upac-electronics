@extends('layouts.base')

@section('title', $product->name . ' — UPAC Electronics')

@push('head')
    <link rel="stylesheet" href="{{ asset('css/catalog-navbar.css') }}?v={{ filemtime(public_path('css/catalog-navbar.css')) }}">
@endpush

@section('content')
    @php
        $currentCategory = $product->category;
        $rayon = $currentCategory?->parent;
    @endphp
    <nav class="hint breadcrumb" style="margin-bottom: 1.25rem;" aria-label="Fil d'Ariane" data-site-reveal="fade">
        <a href="{{ route('home') }}">Accueil</a>
        &rsaquo; <a href="{{ route('catalog.index') }}">Catalogue</a>
        @if ($rayon)
            &rsaquo; <a href="{{ route('catalog.index', ['category' => $rayon->slug]) }}">{{ $rayon->name }}</a>
            &rsaquo; <a href="{{ route('catalog.index', ['category' => $currentCategory->slug]) }}">{{ $currentCategory->name }}</a>
        @elseif ($currentCategory)
            &rsaquo; <a href="{{ route('catalog.index', ['category' => $currentCategory->slug]) }}">{{ $currentCategory->name }}</a>
        @endif
        &rsaquo; <span aria-current="page">{{ $product->name }}</span>
    </nav>

    <div class="product-show">
        <div>
            @if ($product->images->isEmpty())
                <div class="gallery-main" data-site-reveal>
                    <div class="plate" aria-hidden="true"><span>UPAC</span></div>
                    <div class="badge-set">
                        @include('partials.site.product-badge', ['product' => $product])
                    </div>
                </div>
            @else
                @php $firstImage = $product->images->first(); @endphp
                <div class="gallery-main" id="gallery-main" data-site-reveal>
                    <img id="gallery-main-image" src="{{ $firstImage->url }}" alt="{{ $firstImage->alt ?: $product->name }}" width="{{ $firstImage->width }}" height="{{ $firstImage->height }}">
                    <div class="badge-set">
                        @include('partials.site.product-badge', ['product' => $product])
                    </div>
                </div>
                @if ($product->images->count() > 1)
                    <div class="gallery-thumbs" role="group" aria-label="Photos du produit">
                        @foreach ($product->images as $image)
                            <button type="button"
                                    class="gallery-thumb{{ $image->is_primary ? ' is-active' : '' }}"
                                    data-full="{{ $image->url }}"
                                    data-alt="{{ $image->alt ?: $product->name }}"
                                    data-width="{{ $image->width }}"
                                    data-height="{{ $image->height }}"
                                    aria-pressed="{{ $image->is_primary ? 'true' : 'false' }}"
                                    aria-label="Afficher la photo n°{{ $loop->iteration }}">
                                <img src="{{ $image->url }}" alt="" class="{{ $image->is_primary ? 'is-primary' : '' }}" width="{{ $image->width }}" height="{{ $image->height }}">
                            </button>
                        @endforeach
                    </div>
                @endif
            @endif
        </div>

        <div class="product-info" data-site-reveal data-site-reveal-delay="80">
            @if ($brandsEnabled && $product->brand)
                <div class="product-brand">
                    @if ($product->brand->logoUrl())
                        <img src="{{ $product->brand->logoUrl() }}" alt="Logo {{ $product->brand->name }}">
                    @endif
                    <span class="hint">{{ $product->brand->name }}</span>
                </div>
            @endif
            @if ($currentCategory)
                <p class="eyebrow">{{ $currentCategory->name }}</p>
            @endif
            <h1>{{ $product->name }}</h1>
            <p class="sku">Réf. : {{ $product->sku }}</p>
            <p class="stock-line">
                @if ($product->stock > 0)
                    <span class="hint">En stock</span>
                @else
                    <span class="hint">Stock épuisé</span>
                @endif
            </p>
            <div class="product-actions">
                <button type="button" class="btn btn-outline compare-toggle" data-compare-slug="{{ $product->slug }}" data-compare-name="{{ $product->name }}" aria-pressed="false" aria-label="Ajouter {{ $product->name }} à la comparaison">Comparer</button>
            </div>

            @if ($product->description)
                <div class="desc">{{ $product->description }}</div>
            @endif

            <ul class="product-meta-list">
                <li><strong>Référence :</strong> {{ $product->sku }}</li>
                @if ($brandsEnabled && $product->brand)
                    <li><strong>Marque :</strong> {{ $product->brand->name }}</li>
                @endif
                @if ($currentCategory)
                    <li><strong>Rayon :</strong> {{ $rayon?->name ? $rayon->name . ' › ' . $currentCategory->name : $currentCategory->name }}</li>
                @endif
                @if ($product->published_at)
                    <li><strong>Publication :</strong> {{ $product->published_at->translatedFormat('d F Y') }}</li>
                @endif
            </ul>
        </div>
    </div>

    @if ($specsEnabled && $product->specs->isNotEmpty())
        <section class="section" aria-labelledby="specs-title" data-site-reveal>
            <div class="section-head">
                <h2 id="specs-title">Caractéristiques techniques</h2>
            </div>
            <ul class="spec-table">
                @foreach ($product->specs as $spec)
                    <li>
                        <strong>{{ $spec->label }}</strong>
                        <span>{{ $spec->value }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($specsEnabled && filled($product->datasheet_path))
        <section class="section" aria-labelledby="datasheet-title" data-site-reveal>
            <div class="section-head">
                <h2 id="datasheet-title">Fiche technique</h2>
            </div>
            <a class="btn btn-primary" href="{{ route('media.datasheets.show', $product) }}">Télécharger la fiche technique (PDF)</a>
        </section>
    @endif

    @if ($related->isNotEmpty())
        <section class="section" aria-labelledby="related-title" data-site-reveal>
            <div class="section-head">
                <h2 id="related-title">Dans la même gamme</h2>
            </div>
            <div class="cards-grid" data-site-stagger="70">
                @foreach ($related as $product)
                    @include('partials.site.product-card', ['product' => $product])
                @endforeach
            </div>
        </section>
    @endif

    @push('scripts')
    <script>
        (function () {
            var main = document.getElementById('gallery-main-image');
            var group = document.querySelector('.gallery-thumbs');
            if (!main || !group) { return; }

            group.addEventListener('click', function (event) {
                var button = event.target.closest('.gallery-thumb');
                if (!button) { return; }

                var full = button.getAttribute('data-full');
                var alt = button.getAttribute('data-alt') || main.alt;
                var width = button.getAttribute('data-width');
                var height = button.getAttribute('data-height');

                if (full) { main.setAttribute('src', full); }
                main.setAttribute('alt', alt);
                if (width) { main.setAttribute('width', width); }
                if (height) { main.setAttribute('height', height); }

                group.querySelectorAll('.gallery-thumb').forEach(function (item) {
                    var active = item === button;
                    item.classList.toggle('is-active', active);
                    item.setAttribute('aria-pressed', active ? 'true' : 'false');
                });
            });
        })();
    </script>
    @endpush
@endsection
