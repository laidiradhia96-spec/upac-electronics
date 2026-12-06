<div class="site-header{{ request()->routeIs('catalog.*') ? ' site-header--catalogue' : '' }}" data-site-reveal="fade">
    <div class="site-header-inner">
        <a href="{{ route('home') }}" class="brand">
            <span class="brand-logo brand-logo--produit">
                <img src="{{ asset('images/produit/UPAC%20%20logo.webp') }}" alt="UPAC Electronics" width="3000" height="3000">
            </span>
        </a>

        <form action="{{ route('catalog.index') }}" method="GET" class="search-form search-form--inline" role="search">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Rechercher un appareil..." aria-label="Rechercher un appareil">
            <button type="submit" class="btn btn-primary">Rechercher</button>
        </form>

        <nav class="main-nav" aria-label="Navigation principale">
            <ul>
                <li><a href="{{ route('home') }}">Accueil</a></li>
                <li><a href="{{ route('about.index') }}" @if(request()->routeIs('about.index')) aria-current="page" @endif>À propos</a></li>
                <li><a href="{{ route('catalog.index') }}">Électroménager</a></li>
                <li><a href="{{ route('home') }}#trouver-title">Contact</a></li>
            </ul>
        </nav>

        <details class="search-drop">
            <summary class="search-toggle" aria-label="Ouvrir la recherche">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"></circle><path d="M15.5 15.5 21 21"></path></svg>
            </summary>
            <form action="{{ route('catalog.index') }}" method="GET" class="search-form" role="search">
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Rechercher un appareil..." aria-label="Rechercher un appareil">
                <button type="submit" class="btn btn-primary">Rechercher</button>
            </form>
        </details>
    </div>

    <details class="mobile-nav">
        <summary aria-label="Ouvrir le menu">Menu</summary>
        <ul>
            <li><a href="{{ route('home') }}">Accueil</a></li>
            <li><a href="{{ route('about.index') }}" @if(request()->routeIs('about.index')) aria-current="page" @endif>À propos</a></li>
            <li><a href="{{ route('catalog.index') }}">Électroménager</a></li>
            <li><a href="{{ route('home') }}#trouver-title">Contact</a></li>
        </ul>
    </details>
</div>
<script>
(function () {
    var drop = document.querySelector('.search-drop');
    if (!drop) return;
    var input = drop.querySelector('input[type="search"]');
    drop.addEventListener('toggle', function () {
        if (drop.open && input) { input.focus(); }
    });
    document.addEventListener('click', function (e) {
        if (drop.open && !drop.contains(e.target)) { drop.open = false; }
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && drop.open) { drop.open = false; }
    });
})();
</script>
