@extends('layouts.base')

@section('title', 'UPAC Electronics — Électroménager, la technologie en toute confiance.')

@section('content')
    @include('partials.site.hero-slider')

    @if ($families->isNotEmpty())
        <section class="section families-editorial-section" aria-labelledby="familles-title">
            @include('partials.site.families-editorial', ['families' => $families])
        </section>
    @endif

    @push('head')
        <link rel="stylesheet" href="{{ asset('css/families-editorial.css') }}?v={{ filemtime(public_path('css/families-editorial.css')) }}">
        <link rel="stylesheet" href="{{ asset('css/notre-groupe.css') }}?v={{ filemtime(public_path('css/notre-groupe.css')) }}">
        <link rel="stylesheet" href="{{ asset('css/a-propos.css') }}?v={{ filemtime(public_path('css/a-propos.css')) }}">
        <link rel="stylesheet" href="{{ asset('css/home-navbar.css') }}?v={{ filemtime(public_path('css/home-navbar.css')) }}">
        <script src="{{ asset('js/families-slider.js') }}?v={{ filemtime(public_path('js/families-slider.js')) }}" defer></script>
    @endpush

    @php
        $phareTabs = [
            'best' => ['label' => 'Meilleures ventes', 'items' => $bestSellers],
            'newest' => ['label' => 'Nouveautés', 'items' => $newest],
            'all' => ['label' => 'Tous les produits', 'items' => $allProducts],
        ];
    @endphp

    <section class="section" aria-labelledby="phare-title">
        <div class="section-head" data-site-reveal data-site-reveal-delay="80">
            <h2 id="phare-title">Nos produits phares</h2>
        </div>
        <div class="phare-tabs">
            <input class="phare-state" type="radio" name="phare-tab" id="phare-tab-best" checked>
            <input class="phare-state" type="radio" name="phare-tab" id="phare-tab-newest">
            <input class="phare-state" type="radio" name="phare-tab" id="phare-tab-all">
            <div class="phare-nav" role="group" aria-label="Filtrer les produits phares">
                <label class="phare-nav-item phare-nav-item--best" for="phare-tab-best">Meilleures ventes</label>
                <label class="phare-nav-item phare-nav-item--newest" for="phare-tab-newest">Nouveautés</label>
                <label class="phare-nav-item phare-nav-item--all" for="phare-tab-all">Tous les produits</label>
            </div>
            @foreach ($phareTabs as $phareKey => $phareTab)
                <div class="phare-panel phare-panel--{{ $phareKey }}" aria-label="{{ $phareTab['label'] }}">
                    @if ($phareTab['items']->isNotEmpty())
                        <div class="cards-grid" data-site-stagger="70">
                            @foreach ($phareTab['items'] as $product)
                                @include('partials.site.product-card', ['product' => $product])
                            @endforeach
                        </div>
                    @else
                        <p class="phare-empty">
                            @if ($phareKey === 'best')
                                Les meilleures ventes seront affichées dès l'enregistrement des premières commandes.
                            @elseif ($phareKey === 'newest')
                                Aucune nouveauté récente pour le moment.
                            @else
                                Aucun produit publié pour le moment.
                            @endif
                        </p>
                    @endif
                </div>
            @endforeach
        </div>
    </section>

        <header class="group-hero">
            <div class="group-hero__ambient" aria-hidden="true"></div>
            <div class="group-hero__grid">
                <div class="group-hero__editorial" data-site-stagger="110">
                    <p class="group-eyebrow" data-site-reveal>Groupe ALLAB · Algérie</p>
                    <h1 class="group-hero__title" data-site-reveal>Groupe <span>ALLAB</span></h1>
                    <p class="group-hero__text" data-site-reveal>Le Groupe ALLAB est un acteur majeur en Algérie dans la fabrication et la commercialisation de produits électroniques et électroménagers. Il regroupe deux sociétés industrielles, UPAC Electronics et SENTRAX Electronics, et assure la représentation officielle en Algérie de la marque française ARTHUR MARTIN.</p>
                    <div class="group-hero__actions" data-site-reveal>
                        <a class="group-btn group-btn--primary" href="{{ route('catalog.index') }}">Découvrir le catalogue <span aria-hidden="true">→</span></a>
                        <a class="group-btn group-btn--quiet" href="{{ route('home') }}#trouver-title">Nous contacter</a>
                    </div>
                </div>

                <div class="group-hero__visual" data-site-reveal="fade">
                    <div class="group-visual__frame">
                        <svg class="group-visual__filter-defs" width="0" height="0" aria-hidden="true" focusable="false">
                            <defs>
                                <filter id="allab-logo-relief" x="-35%" y="-35%" width="170%" height="170%" color-interpolation-filters="sRGB">
                                    <feGaussianBlur in="SourceAlpha" stdDeviation="1.6" result="blur" />
                                    <feSpecularLighting in="blur" surfaceScale="5" specularConstant="1.05" specularExponent="22" lighting-color="#FFFFFF" result="specular">
                                        <fePointLight x="-180" y="-220" z="240" />
                                    </feSpecularLighting>
                                    <feComposite in="specular" in2="SourceAlpha" operator="in" result="specularMasked" />
                                    <feOffset in="SourceAlpha" dx="8" dy="10" result="extrusionFarAlpha" />
                                    <feOffset in="SourceAlpha" dx="6" dy="7.5" result="extrusionMidAlpha" />
                                    <feOffset in="SourceAlpha" dx="4" dy="5" result="extrusionNearAlpha" />
                                    <feFlood flood-color="#640000" flood-opacity="0.95" result="extrusionColor" />
                                    <feComposite in="extrusionColor" in2="extrusionFarAlpha" operator="in" result="extrusionFar" />
                                    <feComposite in="extrusionColor" in2="extrusionMidAlpha" operator="in" result="extrusionMid" />
                                    <feComposite in="extrusionColor" in2="extrusionNearAlpha" operator="in" result="extrusionNear" />
                                    <feGaussianBlur in="SourceAlpha" stdDeviation="5" result="shadowBlur" />
                                    <feOffset in="shadowBlur" dx="0" dy="12" result="shadowOffset" />
                                    <feFlood flood-color="#043C73" flood-opacity="0.22" result="shadowColor" />
                                    <feComposite in="shadowColor" in2="shadowOffset" operator="in" result="contactShadow" />
                                    <feMerge>
                                        <feMergeNode in="contactShadow" />
                                        <feMergeNode in="extrusionFar" />
                                        <feMergeNode in="extrusionMid" />
                                        <feMergeNode in="extrusionNear" />
                                        <feMergeNode in="SourceGraphic" />
                                        <feMergeNode in="specularMasked" />
                                    </feMerge>
                                </filter>
                            </defs>
                        </svg>
                        <img class="group-visual__photo group-visual__photo--a" src="{{ asset('images/produit/clean-familles/FOURR.jpeg') }}" alt="Four électroménager du groupe" width="1012" height="1080" loading="lazy" decoding="async">
                        <img class="group-visual__photo group-visual__photo--b" src="{{ asset('images/produit/clean-familles/HOTTEE.jpeg') }}" alt="Hotte aspirante du groupe" width="1200" height="1280" loading="lazy" decoding="async">
                        <img class="group-visual__photo group-visual__photo--c" src="{{ asset('images/produit/clean-familles/micronde.jpeg') }}" alt="Micro-ondes du groupe" width="889" height="1080" loading="lazy" decoding="async">
                        <img class="group-visual__photo group-visual__photo--d" src="{{ asset('images/produit/clean-familles/fourneau.jpeg') }}" alt="Fourneau électroménager du groupe" width="750" height="925" loading="lazy" decoding="async">
                        <div class="group-visual__logo-card">
                            <img class="group-visual__logo" src="{{ asset('images/Meshy_AI_.png') }}" alt="Logo Groupe ALLAB" width="1536" height="1024" loading="lazy" decoding="async">
                        </div>
                        <span class="group-visual__tag">Fabrication · Commercialisation · Représentation</span>
                    </div>
                </div>
            </div>
        </header>

    @if ($brands->isNotEmpty())
        @include('partials.site.brands-carousel', ['brands' => $brands])
    @endif

    @php
        $showrooms = collect(config('site.showrooms', []))
            ->filter(fn ($spot) => is_array($spot)
                && filled($spot['name'] ?? null)
                && filled($spot['lat'] ?? null)
                && filled($spot['lng'] ?? null))
            ->values();
        $mapMarker = $showrooms->first();
    @endphp

    <section class="section" aria-labelledby="trouver-title" data-find-enter>
        <div class="section-head" data-site-reveal data-site-reveal-delay="80">
            <h2 id="trouver-title">Où nous trouver</h2>
        </div>
        <div class="find-grid">
            <div class="find-info find-feature">
                <h3 class="find-feature__title" data-site-reveal data-site-reveal-delay="140">Découvrez, comparez, choisissez en toute confiance.</h3>
                <p class="find-feature__lede" data-site-reveal data-site-reveal-delay="180">De la découverte de nos appareils au service après-vente, UPAC Electronics vous accompagne avec des conseils adaptés à vos besoins et un service à votre écoute.</p>
                <ul class="find-feature__points" data-site-stagger="70">
                    <li data-site-reveal>
                        <span class="find-feature__icon" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M12 21s-7-5.5-7-11a7 7 0 0 1 14 0c0 5.5-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>
                        </span>
                        <span>Showroom au premier étage</span>
                    </li>
                    <li data-site-reveal>
                        <span class="find-feature__icon" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                        </span>
                        <span>Conseils personnalisés</span>
                    </li>
                    <li data-site-reveal>
                        <span class="find-feature__icon" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" focusable="false"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                        </span>
                        <span>Service après-vente (SAV)</span>
                    </li>
                    <li data-site-reveal>
                        <span class="find-feature__icon" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M7 17L17 7"/><path d="M8 7h9v9"/></svg>
                        </span>
                        <span>Itinéraire disponible sur Google Maps</span>
                    </li>
                </ul>
            </div>
            <div class="find-map-wrap">
                <div id="upac-map" class="find-map" aria-label="Carte des showrooms UPAC Electronics"></div>
                @if ($showrooms->isNotEmpty())
                    <div class="find-legend">
                        @foreach ($showrooms as $spot)
                            <span class="find-legend-item">
                                <span class="find-legend-dot" style="background: {{ $spot['pin_color'] ?? '#07539B' }}"></span>
                                {{ $spot['legend'] ?? $spot['name'] }}
                            </span>
                        @endforeach
                    </div>
                @endif
                <p class="find-map-note">Emplacements confirmés par UPAC.</p>
            </div>
        </div>
    </section>

    @push('head')
        <link rel="preconnect" href="https://tile.openstreetmap.org">
        <link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}">
        <link rel="stylesheet" href="{{ asset('css/home-find-section.css') }}?v={{ filemtime(public_path('css/home-find-section.css')) }}">
    @endpush
    @push('scripts')
        <script src="{{ asset('vendor/leaflet/leaflet.js') }}" defer></script>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                var el = document.getElementById('upac-map');
                if (!el || typeof L === 'undefined') { return; }
                var map = L.map(el, { scrollWheelZoom: false });
                @if ($showrooms->isNotEmpty())
                map.setView([{{ $mapMarker['lat'] }}, {{ $mapMarker['lng'] }}], 16);
                @else
                map.setView([28.0339, 1.6596], 5);
                @endif
                L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
                }).addTo(map);
                window.__upacMap = map;
                window.__upacMarkers = [];
                @if ($showrooms->isNotEmpty())
                var upacPoints = [];
                    @foreach ($showrooms as $spot)
                        @php
                            $pinColor = $spot['pin_color'] ?? '#07539B';
                            $popupHtml = '<strong>' . e($spot['name']) . '</strong>'
                                . (filled($spot['description'] ?? null) ? '<br>' . e($spot['description']) : '')
                                . '<br><a href="https://www.google.com/maps/dir/?api=1&destination=' . $spot['lat'] . '%2C' . $spot['lng'] . '" target="_blank" rel="noopener">Itinéraire</a>';
                        @endphp
                var upacIcon = L.divIcon({
                    className: 'upac-pin',
                    html: '<svg width="30" height="40" viewBox="0 0 30 40" xmlns="http://www.w3.org/2000/svg"><path d="M15 0C6.7 0 0 6.7 0 15c0 11 15 25 15 25s15-14 15-25C30 6.7 23.3 0 15 0z" fill="{!! $pinColor !!}" stroke="#FFFFFF" stroke-width="1.5"/><circle cx="15" cy="15" r="5.5" fill="#FFFFFF"/></svg>',
                    iconSize: [30, 40],
                    iconAnchor: [15, 40],
                    popupAnchor: [0, -38]
                });
                var marker = L.marker([{{ $spot['lat'] }}, {{ $spot['lng'] }}], { icon: upacIcon, title: {!! json_encode($spot['name']) !!} }).addTo(map);
                marker.bindPopup({!! json_encode($popupHtml) !!});
                @if ($loop->first)
                marker.openPopup();
                @endif
                upacPoints.push([{{ $spot['lat'] }}, {{ $spot['lng'] }}]);
                window.__upacMarkers.push(marker);
                    @endforeach
                if (upacPoints.length > 1) { map.fitBounds(upacPoints, { padding: [50, 50] }); }
                @endif
            });
        </script>
        <script>
            (function () {
                'use strict';
                var section = document.querySelector('[data-find-enter]');
                if (!section) { return; }
                if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) { return; }
                if (!('IntersectionObserver' in window)) { return; }

                section.classList.add('is-find-enter-ready');

                var observer = new IntersectionObserver(function (entries) {
                    entries.forEach(function (entry) {
                        if (!entry.isIntersecting || section.classList.contains('is-find-entering')) { return; }
                        section.classList.add('is-find-entering');
                        observer.disconnect();
                    });
                }, { root: null, threshold: 0.12 });

                observer.observe(section);

                var mapWrap = section.querySelector('.find-map-wrap');
                if (!mapWrap) { return; }
                mapWrap.addEventListener('animationend', function (event) {
                    if (event.target !== mapWrap || event.animationName !== 'upac-find-enter-right') { return; }
                    if (window.__upacMap && typeof window.__upacMap.invalidateSize === 'function') {
                        window.__upacMap.invalidateSize();
                    }
                });
            })();
        </script>
        <script>
            (function () {
                'use strict';
                var hero = document.querySelector('.hero-band');
                var head = document.querySelector('.page-head');
                if (!hero || !head) { return; }
                var header = head.querySelector('.site-header');
                var mobileNav = head.querySelector('.mobile-nav');
                var observer = null;
                var onScroll = null;
                var frame = 0;
                var resizeTimer = 0;

                function limit() {
                    return header ? Math.round(header.getBoundingClientRect().height) : 0;
                }

                function apply(past) {
                    head.classList.toggle('is-past-hero', past);
                }

                function sync() {
                    apply(hero.getBoundingClientRect().bottom <= limit() + 1);
                }

                function stop() {
                    if (observer) { observer.disconnect(); observer = null; }
                    if (onScroll) { window.removeEventListener('scroll', onScroll); onScroll = null; }
                    if (frame) { window.cancelAnimationFrame(frame); frame = 0; }
                }

                function start() {
                    stop();
                    var top = limit();
                    if ('IntersectionObserver' in window) {
                        observer = new IntersectionObserver(function (entries) {
                            for (var i = 0; i < entries.length; i += 1) {
                                var entry = entries[i];
                                apply(!entry.isIntersecting && entry.boundingClientRect.bottom <= limit() + 1);
                            }
                        }, { root: null, rootMargin: '-' + top + 'px 0px 0px 0px', threshold: 0 });
                        observer.observe(hero);
                    } else {
                        onScroll = function () {
                            if (frame) { return; }
                            frame = window.requestAnimationFrame(function () { frame = 0; sync(); });
                        };
                        window.addEventListener('scroll', onScroll, { passive: true });
                    }
                    sync();
                }

                function init() {
                    start();
                    window.addEventListener('resize', function () {
                        window.clearTimeout(resizeTimer);
                        resizeTimer = window.setTimeout(start, 150);
                    });
                    if (mobileNav) {
                        mobileNav.addEventListener('toggle', function () {
                            window.clearTimeout(resizeTimer);
                            resizeTimer = window.setTimeout(start, 0);
                        });
                    }
                    window.addEventListener('load', sync, { once: true });
                }

                if (document.readyState === 'loading') {
                    document.addEventListener('DOMContentLoaded', init, { once: true });
                } else {
                    init();
                }
            })();
        </script>
    @endpush
@endsection
