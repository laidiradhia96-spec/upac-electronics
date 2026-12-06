<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Administration — UPAC Electronics')</title>
    <link rel="stylesheet" href="{{ asset('css/upac.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin-nav.css') }}?v={{ filemtime(public_path('css/admin-nav.css')) }}">
</head>
<body class="admin-body">
<a class="admin-skip-link" href="#admin-content">Aller au contenu</a>

<div class="admin-shell">
    <aside class="admin-sidebar" id="admin-sidebar">
        @include('partials.admin.sidebar')
    </aside>

    <div class="admin-sidebar-backdrop" aria-hidden="true"></div>

    <div class="admin-main-column">
        <header class="admin-topbar">
            <button class="admin-menu-toggle" type="button" aria-controls="admin-sidebar" aria-expanded="false" aria-label="Ouvrir le menu d'administration">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button>

            <div class="admin-brand">
                <a href="{{ route('admin.products.index') }}" class="admin-brand-logo">
                    <img src="{{ asset('images/upac-electronics-logo-clean-2x.png') }}" alt="UPAC Electronics" width="266" height="144">
                </a>
                <span class="admin-brand-divider" aria-hidden="true"></span>
                <span class="admin-brand-label">Administration</span>
            </div>

            <div class="admin-topbar-spacer"></div>

            @auth
                <div class="admin-user" aria-label="Utilisateur connecté">
                    <span class="admin-user-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name ?: 'U', 0, 1)) }}</span>
                    <span class="admin-user-meta">
                        <strong>{{ auth()->user()->name }}</strong>
                        <small>{{ auth()->user()->isAdmin() ? 'Administrateur' : auth()->user()->email }}</small>
                    </span>
                </div>
            @endauth
        </header>

        <main id="admin-content" class="admin-content">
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

        <footer class="site-footer">
            <p>Administration — UPAC Electronics</p>
        </footer>
    </div>
</div>

<script>
(function () {
    var shell = document.querySelector('.admin-shell');
    var toggle = document.querySelector('.admin-menu-toggle');
    var sidebar = document.getElementById('admin-sidebar');
    var backdrop = document.querySelector('.admin-sidebar-backdrop');
    if (!shell || !toggle || !sidebar || !backdrop) return;

    function setOpen(open, restoreFocus) {
        shell.classList.toggle('menu-open', open);
        document.body.classList.toggle('admin-menu-open', open);
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        toggle.setAttribute('aria-label', open ? "Fermer le menu d'administration" : "Ouvrir le menu d'administration");
        if (open) {
            var first = sidebar.querySelector('a, button');
            if (first) first.focus();
        } else if (restoreFocus) {
            toggle.focus();
        }
    }

    toggle.addEventListener('click', function () {
        setOpen(toggle.getAttribute('aria-expanded') !== 'true', false);
    });

    backdrop.addEventListener('click', function () {
        setOpen(false, true);
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && shell.classList.contains('menu-open')) {
            setOpen(false, true);
        }
    });

    window.addEventListener('resize', function () {
        if (window.innerWidth > 760 && shell.classList.contains('menu-open')) {
            setOpen(false, false);
        }
    });
})();
</script>
</body>
</html>
