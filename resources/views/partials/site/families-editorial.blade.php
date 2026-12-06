@php
    $editorialFamilies = collect($families ?? [])->values();
@endphp

<div class="families-editorial">
    <header class="families-editorial__intro">
        <h2 id="familles-title" data-site-reveal>Nos familles de produits</h2>
    </header>

    @if ($editorialFamilies->isNotEmpty())
        <div class="families-editorial__slider" data-family-slider>
            <div class="families-editorial__track" id="families-editorial-track" data-family-track role="group" aria-roledescription="carousel" aria-label="Familles de produits UPAC Electronics">
            @foreach ($editorialFamilies as $editorialFamily)
                @php
                    $editorialName = (string) ($editorialFamily->name ?? '');
                    $editorialSlug = filled($editorialFamily->slug ?? null) ? (string) $editorialFamily->slug : null;
                    $editorialHref = $editorialSlug ? route('catalog.index', ['category' => $editorialSlug]) : null;
                    $editorialHasImage = $editorialFamily->hasImage();
                    $editorialImage = $editorialHasImage ? $editorialFamily->imageUrl() : null;
                    $editorialAlt = $editorialName;
                    $editorialLabel = $editorialName . ' — découvrir les produits de cette famille';
                    $editorialRevealDelay = 180 + ($loop->index * 65);
                    $editorialLoading = $loop->index < 3 ? 'eager' : 'lazy';
                @endphp
                @if ($editorialHref)
                    <a class="families-editorial__card" href="{{ $editorialHref }}" aria-label="{{ $editorialLabel }}" data-site-reveal data-site-reveal-delay="{{ $editorialRevealDelay }}">
                @else
                    <div class="families-editorial__card" data-site-reveal data-site-reveal-delay="{{ $editorialRevealDelay }}">
                @endif
                    <span class="families-editorial__media">
                        @if ($editorialHasImage)
                            <img src="{{ $editorialImage }}"
                                 alt="{{ $editorialAlt !== '' ? $editorialAlt : $editorialName }}"
                                 loading="{{ $editorialLoading }}"
                                 decoding="async"
                                 draggable="false">
                        @else
                            <span class="families-editorial__placeholder" aria-hidden="true">
                                <svg viewBox="0 0 120 120" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="14" y="20" width="92" height="80" rx="10"/>
                                    <circle cx="43" cy="47" r="8"/>
                                    <path d="M22 92l26-26 18 18 12-12 20 20"/>
                                </svg>
                            </span>
                        @endif
                    </span>
                    <span class="families-editorial__body">
                        <span class="families-editorial__label">
                            <span class="families-editorial__name">{{ $editorialName }}</span>
                            <span class="families-editorial__name-rule" aria-hidden="true"></span>
                        </span>
                        <span class="families-editorial__plus" aria-hidden="true">+</span>
                    </span>
                @if ($editorialHref)
                    </a>
                @else
                    </div>
                @endif
            @endforeach
            </div>

            <button type="button" class="families-editorial__arrow families-editorial__arrow--prev" data-family-prev aria-controls="families-editorial-track" aria-label="Catégorie précédente">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>
            </button>
            <button type="button" class="families-editorial__arrow families-editorial__arrow--next" data-family-next aria-controls="families-editorial-track" aria-label="Catégorie suivante">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 18l6-6-6-6"/></svg>
            </button>
        </div>
    @endif
</div>
