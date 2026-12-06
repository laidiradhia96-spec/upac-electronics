@extends('layouts.base')

@section('title', 'Groupe ALLAB — UPAC Electronics')
@section('meta_description', "Le Groupe ALLAB est un acteur majeur en Algérie dans la fabrication et la commercialisation de produits électroniques et électroménagers.")

@push('head')
    <link rel="stylesheet" href="{{ asset('css/notre-groupe.css') }}?v={{ filemtime(public_path('css/notre-groupe.css')) }}">
@endpush

@section('content')
    <article class="group-page">
        <section class="group-thesis" aria-labelledby="group-thesis-title">
            <div class="group-thesis__intro" data-site-reveal>
                <p class="group-kicker">Le groupe</p>
                <h2 id="group-thesis-title">Une maison, trois signatures.</h2>
            </div>
            <div class="group-thesis__body" data-site-reveal data-site-reveal-delay="90">
                <p>Deux sociétés industrielles et une représentation officielle en Algérie : le Groupe ALLAB réunit des activités complémentaires autour de l’électronique et de l’électroménager.</p>
                <div class="group-thesis__marks" aria-label="Domaines du Groupe ALLAB">
                    <span>Fabrication</span>
                    <span>Commercialisation</span>
                    <span>Représentation</span>
                </div>
            </div>
        </section>

        <section class="group-entities" aria-labelledby="group-entities-title">
            <div class="group-entities__inner">
                <div class="group-entities__head" data-site-reveal>
                    <p class="group-kicker">Nos entités</p>
                    <h2 id="group-entities-title">Trois identités, un même groupe.</h2>
                </div>

                <div class="group-entity" data-site-reveal>
                    <p class="group-entity__num">01</p>
                    <div class="group-entity__brand">
                        <img src="{{ asset('images/upac-electronics-logo-clean-2x.png') }}" alt="Logo UPAC Electronics" width="266" height="144" loading="lazy">
                    </div>
                    <div class="group-entity__copy">
                        <h3>UPAC Electronics</h3>
                        <p>Société industrielle du Groupe ALLAB, dédiée à la fabrication et à la commercialisation de produits électroniques et électroménagers.</p>
                    </div>
                </div>

                <div class="group-entity group-entity--sentrax" data-site-reveal>
                    <p class="group-entity__num">02</p>
                    <div class="group-entity__brand">
                        <span class="group-wordmark">SENTRAX</span>
                    </div>
                    <div class="group-entity__copy">
                        <h3>SENTRAX Electronics</h3>
                        <p>Société industrielle du Groupe ALLAB, mentionnée dans la présentation officielle du groupe.</p>
                    </div>
                </div>

                <div class="group-entity" data-site-reveal>
                    <p class="group-entity__num">03</p>
                    <div class="group-entity__brand">
                        <img src="{{ asset('images/brands/arthur%20martin.jpeg') }}" alt="Logo Arthur Martin" width="1600" height="254" loading="lazy">
                    </div>
                    <div class="group-entity__copy">
                        <h3>ARTHUR MARTIN</h3>
                        <p>Le Groupe ALLAB assure la représentation officielle en Algérie de la marque française ARTHUR MARTIN.</p>
                    </div>
                </div>
            </div>
        </section>

        <section class="group-closing" aria-labelledby="group-closing-title">
            <div class="group-closing__inner" data-site-reveal>
                <p class="group-kicker">Poursuivre la découverte</p>
                <h2 id="group-closing-title">Le savoir-faire du groupe, à portée de main.</h2>
                <div class="group-closing__actions">
                    <a class="group-btn group-btn--light" href="{{ route('catalog.index') }}">Voir le catalogue <span aria-hidden="true">→</span></a>
                    <a class="group-btn group-btn--outline" href="{{ route('about.index') }}">En savoir plus sur UPAC</a>
                </div>
            </div>
        </section>
    </article>
@endsection
