<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="@yield('meta_description', 'UPAC Electronics — boutique d\'électroménager premium en Algérie. La technologie, en toute confiance.')">
    <title>@yield('title', 'UPAC Electronics — La technologie, en toute confiance.')</title>
    <link rel="stylesheet" href="{{ asset('css/upac.css') }}?v={{ filemtime(public_path('css/upac.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/site-motion.css') }}?v={{ filemtime(public_path('css/site-motion.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/compare.css') }}?v={{ filemtime(public_path('css/compare.css')) }}">
    <script src="{{ asset('js/site-motion.js') }}?v={{ filemtime(public_path('js/site-motion.js')) }}"></script>
    <script src="{{ asset('js/compare.js') }}?v={{ filemtime(public_path('js/compare.js')) }}" defer></script>
    @stack('head')
</head>
<body>
    <a class="skip-link" href="#contenu">Aller au contenu principal</a>

    @php
        $heroVideoOverlay = request()->routeIs('home') && ($heroHasVideo ?? false);
    @endphp
    <div class="page-head{{ $heroVideoOverlay ? ' page-head--overlay' : '' }}">
        @include('partials.site.topbar')
        @include('partials.site.header')
    </div>

    <main id="contenu">
        @if (session('status'))
            <div class="alert alert-success" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-errors" role="alert">
                <strong>Veuillez corriger les erreurs suivantes :</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    @include('partials.site.footer')

    <div id="compare-root" class="compare-root" data-compare-url="{{ route('compare.index') }}" data-compare-max="4">
        <div id="compare-bar" class="compare-bar" role="region" aria-label="Sélection de comparaison" hidden>
            <div class="compare-bar-inner">
                <p id="compare-status" class="compare-bar-status" aria-live="polite">0 produit(s) sélectionné(s)</p>
                <div id="compare-chips" class="compare-bar-chips"></div>
                <button type="button" id="compare-clear" class="btn btn-outline btn-sm">Vider</button>
                <a id="compare-open" class="btn btn-primary btn-sm" href="{{ route('compare.index') }}" aria-disabled="true">Comparer (<span id="compare-count">0</span>)</a>
                <p id="compare-message" class="compare-bar-message" role="status" aria-live="polite"></p>
            </div>
        </div>
        <div id="compare-modal" class="compare-modal" role="dialog" aria-modal="true" aria-labelledby="compare-modal-title" hidden>
            <div class="compare-modal__backdrop" data-compare-close></div>
            <div class="compare-modal__panel" role="document">
                <header class="compare-modal__head">
                    <h2 id="compare-modal-title" class="compare-modal__title">Comparateur de produits</h2>
                    <button type="button" class="compare-modal__close" data-compare-close aria-label="Fermer la comparaison">&times;</button>
                </header>
                <div id="compare-modal-body" class="compare-modal__body" aria-live="polite"></div>
            </div>
        </div>
    </div>

    @stack('scripts')
</body>
</html>
