@php
    $coverflowFamilies = collect($families ?? [])->values();
    $coverflowTotal = $coverflowFamilies->count();
    $coverflowHalf = intdiv($coverflowTotal, 2);
@endphp

<div class="families-coverflow" data-coverflow>
    <div class="families-coverflow__stage"
         data-coverflow-stage
         role="group"
         aria-roledescription="carrousel"
         aria-label="Familles de produits UPAC Electronics"
         aria-describedby="families-coverflow-hint">
        <canvas class="families-coverflow__gl" data-coverflow-gl aria-hidden="true"></canvas>
        @foreach ($coverflowFamilies as $coverflowIndex => $coverflowFamily)
            @php
                $coverflowName = (string) ($coverflowFamily->name ?? '');
                $coverflowSlug = filled($coverflowFamily->slug ?? null) ? (string) $coverflowFamily->slug : null;
                $coverflowHref = $coverflowSlug ? route('catalog.index', ['category' => $coverflowSlug]) : null;
                $coverflowHasImage = $coverflowFamily->hasImage();
                $coverflowImage = $coverflowHasImage ? $coverflowFamily->imageUrl() : null;
                $coverflowAlt = $coverflowName;
                $coverflowOffset = $coverflowIndex;
                if ($coverflowOffset > $coverflowHalf) {
                    $coverflowOffset -= $coverflowTotal;
                }
                $coverflowDistance = abs($coverflowOffset);
                $coverflowDirection = $coverflowOffset < 0 ? -1 : 1;
            @endphp
            <a class="families-coverflow__card{{ $coverflowIndex === 0 ? ' is-active' : '' }}"
               @if ($coverflowHref) href="{{ $coverflowHref }}" @endif
               data-coverflow-card
               data-index="{{ $coverflowIndex }}"
               data-name="{{ $coverflowName }}"
               data-distance="{{ $coverflowDistance }}"
               data-dir="{{ $coverflowDirection }}"
               draggable="false"
               aria-label="{{ $coverflowName }} — voir les produits de cette famille"
               @if ($coverflowIndex === 0) aria-current="true" tabindex="0" @else aria-hidden="true" tabindex="-1" @endif>
                <span class="families-coverflow__media">
                    <span class="families-coverflow__media-inner">
                        @if ($coverflowHasImage)
                            <img src="{{ $coverflowImage }}"
                                 alt="{{ $coverflowAlt !== '' ? $coverflowAlt : $coverflowName }}"
                                 loading="{{ $coverflowIndex < 3 ? 'eager' : 'lazy' }}"
                                 decoding="async"
                                 draggable="false">
                        @else
                            <span class="families-coverflow__placeholder" aria-hidden="true">
                                <svg viewBox="0 0 120 120" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="14" y="20" width="92" height="80" rx="10"/>
                                    <circle cx="43" cy="47" r="8"/>
                                    <path d="M22 92l26-26 18 18 12-12 20 20"/>
                                </svg>
                                <span class="families-coverflow__placeholder-text">Visuel en attente</span>
                            </span>
                        @endif
                    </span>
                </span>
                <span class="families-coverflow__card-name">{{ $coverflowName }}</span>
                <span class="families-coverflow__card-action" aria-hidden="true">Découvrir la famille <span aria-hidden="true">→</span></span>
            </a>
        @endforeach
    </div>

    <div class="families-coverflow__controls">
        <button type="button" class="families-coverflow__arrow" data-coverflow-prev aria-label="Famille précédente">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>
        </button>

        <div class="families-coverflow__progress"
             data-coverflow-progress
             aria-live="polite"
             aria-atomic="true"
             aria-label="Famille 1 sur {{ $coverflowTotal }} : {{ $coverflowFamilies->isNotEmpty() ? $coverflowFamilies->first()->name : '' }}">
            <span class="families-coverflow__count" data-coverflow-count>{{ str_pad((string) min($coverflowTotal, 1), 2, '0', STR_PAD_LEFT) }} / {{ str_pad((string) $coverflowTotal, 2, '0', STR_PAD_LEFT) }}</span>
            <span class="families-coverflow__dots" data-coverflow-dots role="group" aria-label="Choisir une famille">
                @foreach ($coverflowFamilies as $coverflowIndex => $coverflowFamily)
                    <button type="button"
                            class="families-coverflow__dot"
                            data-coverflow-dot
                            data-index="{{ $coverflowIndex }}"
                            aria-label="Aller à la famille {{ $coverflowFamily['name'] }}"
                            @if ($coverflowIndex === 0) aria-current="true" @endif></button>
                @endforeach
            </span>
            <span class="families-coverflow__sr-only" data-coverflow-status>{{ $coverflowFamilies->isNotEmpty() ? $coverflowFamilies->first()->name : '' }}</span>
        </div>

        <button type="button" class="families-coverflow__arrow" data-coverflow-next aria-label="Famille suivante">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 18l6-6-6-6"/></svg>
        </button>
    </div>

    <p class="families-coverflow__sr-only" id="families-coverflow-hint">Faites glisser les cartes ou utilisez les flèches gauche et droite pour explorer les familles.</p>
</div>
