@php
    $catalogActive = request()->routeIs('admin.products.*', 'admin.categories.*', 'admin.subcategories.*', 'admin.brands.*');
    $settingsActive = request()->routeIs('admin.settings.*');
@endphp

<nav class="admin-nav" aria-label="Navigation de l'administration">
    <div class="admin-sidebar-head">
        <span>Navigation</span>
    </div>

    <p class="admin-nav-group" @if ($catalogActive) data-active="true" @endif>Catalogue</p>
    <ul class="admin-nav-list">
        <li>
            <a href="{{ route('admin.products.index') }}" class="admin-nav-link @if (request()->routeIs('admin.products.*')) is-active @endif" @if (request()->routeIs('admin.products.*')) aria-current="page" @endif>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7.5 12 3l9 4.5-9 4.5-9-4.5Z"/><path d="M3 7.5v9L12 21l9-4.5v-9"/><path d="M12 12v9"/></svg>
                <span>Produits</span>
            </a>
        </li>
        <li>
            <a href="{{ route('admin.categories.index') }}" class="admin-nav-link @if (request()->routeIs('admin.categories.*')) is-active @endif" @if (request()->routeIs('admin.categories.*')) aria-current="page" @endif>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
                <span>Catégories</span>
            </a>
        </li>
        <li>
            <a href="{{ route('admin.subcategories.index') }}" class="admin-nav-link @if (request()->routeIs('admin.subcategories.*')) is-active @endif" @if (request()->routeIs('admin.subcategories.*')) aria-current="page" @endif>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 3 9 5-9 5-9-5 9-5Z"/><path d="m3 12 9 5 9-5"/><path d="m3 16 9 5 9-5"/></svg>
                <span>Sous-catégories</span>
            </a>
        </li>
        <li>
            <a href="{{ route('admin.brands.index') }}" class="admin-nav-link @if (request()->routeIs('admin.brands.*')) is-active @endif" @if (request()->routeIs('admin.brands.*')) aria-current="page" @endif>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L3.4 13.4a2 2 0 0 1-.6-1.4V4a1 1 0 0 1 1-1h8a2 2 0 0 1 1.4.6l7.4 7.4a2 2 0 0 1 0 2.4Z"/><circle cx="7.5" cy="7.5" r="1.3"/></svg>
                <span>Marques</span>
            </a>
        </li>
    </ul>

    <p class="admin-nav-group" @if ($settingsActive) data-active="true" @endif>Configuration</p>
    <ul class="admin-nav-list">
        <li>
            <a href="{{ route('admin.settings.index') }}" class="admin-nav-link @if ($settingsActive) is-active @endif" @if ($settingsActive) aria-current="page" @endif>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/><circle cx="9" cy="7" r="2"/><circle cx="15" cy="12" r="2"/><circle cx="8" cy="17" r="2"/></svg>
                <span>Informations du site</span>
            </a>
        </li>
    </ul>

    <p class="admin-nav-group">Compte</p>
    <ul class="admin-nav-list">
        <li>
            <form action="{{ route('admin.logout') }}" method="POST" class="admin-logout-form">
                @csrf
                <button type="submit" class="admin-logout">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 17l5-5-5-5"/><path d="M15 12H3"/><path d="M21 19V5a2 2 0 0 0-2-2h-5"/></svg>
                    <span>Déconnexion</span>
                </button>
            </form>
        </li>
    </ul>
</nav>
