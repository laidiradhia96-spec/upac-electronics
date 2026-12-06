@php
    $brands = collect($brands ?? [])->filter(fn ($brand) => filled($brand->name ?? null));
@endphp
<section class="brands-band" aria-label="Nos marques" data-site-reveal="fade">
    <div class="container">
        @if ($brands->isNotEmpty())
            <p class="brands-eyebrow"><span class="eyebrow eyebrow--muted">Nos marques</span></p>
            <div class="brands-viewport" tabindex="0" aria-label="Défiler les marques">
                <div class="brands-track">
                    @foreach (range(1, 2) as $copy)
                        <div class="brands-group" @if ($copy === 2) aria-hidden="true" @endif>
                            @foreach ($brands as $brand)
                                @if ($brand->hasLogo())
                                    <div class="brand-item">
                                        <img src="{{ $brand->logoUrl() }}" alt="Logo {{ $brand->name }}" loading="lazy" decoding="async">
                                    </div>
                                @else
                                    <div class="brand-item brand-item--text">
                                        <span>{{ $brand->name }}</span>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </div>
        @else
            <p class="brands-empty">
                <span class="eyebrow eyebrow--muted">Nos marques</span>
                <span>Une sélection de marques partenaires — mise en place en cours.</span>
            </p>
        @endif
    </div>
</section>
