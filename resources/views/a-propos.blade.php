@extends('layouts.base')

@section('title', 'À propos d’UPAC Electronics — UPAC Electronics')
@section('meta_description', "Fondée sur une expertise de plusieurs décennies dans la distribution de composants et de solutions électroniques, UPAC Electronics s’est imposée comme une référence fiable en Algérie.")

@push('head')
    <link rel="stylesheet" href="{{ asset('css/a-propos.css') }}?v={{ filemtime(public_path('css/a-propos.css')) }}">
@endpush

@push('scripts')
    <script>
        (function () {
            var video = document.querySelector('.about-hero__video');
            if (!video) return;
            if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                video.pause();
                video.removeAttribute('autoplay');
            }
        })();
    </script>
@endpush

@section('content')
    <article class="about-page">
        <header class="about-hero">
            <div class="about-hero__inner">
                <div class="about-hero__copy" data-site-stagger="110">
                    <p class="about-eyebrow" data-site-reveal>Notre maison · Algérie</p>
                    <h1 class="about-hero__title" data-site-reveal>À propos d’UPAC Electronics</h1>
                    <p class="about-hero__lead" data-site-reveal>Fondée sur une expertise de plusieurs décennies dans la distribution de composants et de solutions électroniques, UPAC Electronics s’est imposée comme une référence fiable pour les particuliers, les professionnels et les entreprises en Algérie.</p>
                    <p class="about-hero__note" data-site-reveal>UPAC Electronics est une enseigne du Groupe ALLAB.</p>
                    <div class="about-hero__actions" data-site-reveal>
                        <a class="about-btn about-btn--primary" href="{{ route('catalog.index') }}">Découvrir le catalogue <span aria-hidden="true">→</span></a>
                        <a class="about-btn about-btn--quiet" href="{{ route('home') }}#trouver-title">Nous trouver</a>
                    </div>
                </div>

                <div class="about-hero__visual" data-site-reveal="fade">
                    <div class="about-hero__frame">
                        <video class="about-hero__video" width="640" height="368" autoplay muted loop playsinline preload="metadata" poster="{{ asset('images/upac-electronics-logo-alpha.png') }}" aria-label="Vidéo de présentation d’UPAC Electronics">
                            <source src="{{ asset('images/produit/a%20propos.mp4') }}" type="video/mp4">
                        </video>
                    </div>
                    <p class="about-hero__caption">Vidéo de présentation d’UPAC Electronics</p>
                </div>
            </div>
        </header>

        <section class="about-values" aria-label="Nos priorités">
            <div class="about-values__inner" data-site-stagger="90">
                <article class="about-value" data-site-reveal>
                    <p class="about-value__num">01</p>
                    <h2>Expertise</h2>
                    <p>Distribution de composants et de solutions électroniques.</p>
                </article>
                <article class="about-value" data-site-reveal>
                    <p class="about-value__num">02</p>
                    <h2>Sélection rigoureuse</h2>
                    <p>Une sélection de produits pensée pour la fiabilité.</p>
                </article>
                <article class="about-value" data-site-reveal>
                    <p class="about-value__num">03</p>
                    <h2>Accompagnement</h2>
                    <p>Du conseil initial à l’accompagnement après l’achat.</p>
                </article>
            </div>
        </section>

        <section class="about-engagement" aria-labelledby="about-engagement-title">
            <div class="about-engagement__intro" data-site-reveal>
                <p class="about-kicker">Notre engagement</p>
                <h2 id="about-engagement-title">Une relation de confiance durable.</h2>
            </div>
            <div class="about-engagement__body" data-site-reveal data-site-reveal-delay="90">
                <p>Notre engagement repose sur une sélection rigoureuse de produits, une qualité de service constante et une attention particulière portée à chaque projet, du conseil initial à l’accompagnement après l’achat.</p>
                <p>À travers notre catalogue et notre réseau, nous construisons une relation de confiance durable avec nos clients, en mettant l’innovation, la disponibilité et la transparence au service de leurs besoins.</p>
            </div>
        </section>

        <section class="about-cta" aria-labelledby="about-cta-title">
            <div class="about-cta__inner" data-site-reveal>
                <p class="about-kicker">Poursuivre</p>
                <h2 id="about-cta-title">La technologie, en toute confiance.</h2>
                <div class="about-cta__actions">
                    <a class="about-btn about-btn--light" href="{{ route('catalog.index') }}">Voir le catalogue <span aria-hidden="true">→</span></a>
                    <a class="about-btn about-btn--outline" href="{{ route('home') }}#trouver-title">Où nous trouver</a>
                </div>
            </div>
        </section>
    </article>
@endsection
