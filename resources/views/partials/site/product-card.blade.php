@props(['product'])
@php
    $image = $product->primaryImage;
@endphp
<article class="product-card" data-site-reveal>
    <a class="product-card-img" href="{{ route('catalog.show', $product->slug) }}" aria-label="{{ $product->name }}">
        @if ($image)
            <img src="{{ $image->url }}" alt="{{ $image->alt ?: $product->name }}" loading="lazy" width="{{ $image->width }}" height="{{ $image->height }}">
        @else
            <div class="plate" aria-hidden="true"><span>UPAC</span></div>
        @endif
        <div class="badge-set">
            @include('partials.site.product-badge', ['product' => $product])
        </div>
    </a>
    <div class="product-card-body">
        @if ($product->category)
            <p class="cat">{{ $product->category->name }}</p>
        @endif
        @if ($product->relationLoaded('brand') && $product->brand)
            <p class="card-sku card-brand">Marque : {{ $product->brand->name }}</p>
        @endif
        <h3><a href="{{ route('catalog.show', $product->slug) }}">{{ $product->name }}</a></h3>
        @if (filled($product->sku))
            <p class="card-sku">Réf. : {{ $product->sku }}</p>
        @endif
        <div class="product-card-footer">
            <a class="btn btn-outline btn-sm" href="{{ route('catalog.show', $product->slug) }}">Voir la fiche</a>
            <button type="button" class="btn btn-outline btn-sm compare-toggle" data-compare-slug="{{ $product->slug }}" data-compare-name="{{ $product->name }}" aria-pressed="false" aria-label="Ajouter {{ $product->name }} à la comparaison">Comparer</button>
        </div>
    </div>
</article>
