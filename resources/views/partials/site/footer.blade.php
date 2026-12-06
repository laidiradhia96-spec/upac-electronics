<footer class="site-footer">
    <div class="footer-grid" data-site-stagger="90">
        <div class="footer-brand-zone" data-site-reveal>
            <img class="footer-logo" src="{{ asset('images/upac-electronics-logo-clean-2x.png') }}" alt="UPAC Electronics" width="266" height="144" loading="lazy" decoding="async">
            <p class="footer-brand-copy">
                <span class="footer-brand-signature">La technologie, en toute confiance.</span>
                Électroménager et appareils domestiques en Algérie.
            </p>
        </div>

        <section class="footer-contact-zone" aria-labelledby="footer-contact-title" data-site-reveal>
            <h2 id="footer-contact-title">Contact</h2>
            <ul class="footer-contact-list">
                <li class="footer-contact-item">
                    <span class="footer-contact-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="currentColor" focusable="false"><path d="M6.6 2.8h3l1.5 4-2 1.4a12.2 12.2 0 0 0 5.7 5.7l1.4-2 4 1.5v3a2.6 2.6 0 0 1-2.9 2.6C10.2 18.6 5.4 13.8 4.6 5.7a2.6 2.6 0 0 1 2-2.9Z"/></svg>
                    </span>
                    <span class="footer-contact-content">
                        <span class="footer-contact-label">Commercial</span>
                        <a href="tel:+213660372386">+213 660 372 386</a>
                    </span>
                </li>
                <li class="footer-contact-item">
                    <span class="footer-contact-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="currentColor" focusable="false"><path d="M6.6 2.8h3l1.5 4-2 1.4a12.2 12.2 0 0 0 5.7 5.7l1.4-2 4 1.5v3a2.6 2.6 0 0 1-2.9 2.6C10.2 18.6 5.4 13.8 4.6 5.7a2.6 2.6 0 0 1 2-2.9Z"/></svg>
                    </span>
                    <span class="footer-contact-content">
                        <span class="footer-contact-label">Service après-vente</span>
                        <a href="tel:+213660361498">+213 660 361 498</a>
                    </span>
                </li>
                <li class="footer-contact-item">
                    <span class="footer-contact-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3.5 6.5 8.5 6.5 8.5-6.5"/></svg>
                    </span>
                    <span class="footer-contact-content">
                        <span class="footer-contact-label">E-mail</span>
                        <a href="mailto:upacinfo.dz@gmail.com">upacinfo.dz@gmail.com</a>
                    </span>
                </li>
                <li class="footer-contact-item">
                    <span class="footer-contact-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M12 21s7-6.3 7-11a7 7 0 1 0-14 0c0 4.7 7 11 7 11Z"/><circle cx="12" cy="10" r="2.5"/></svg>
                    </span>
                    <span class="footer-contact-content">
                        <span class="footer-contact-label">Adresse</span>
                        <address>Zone Industrielle, 34000 Bordj Bou Arréridj, Algérie</address>
                    </span>
                </li>
            </ul>
        </section>

        <nav class="footer-nav-zone" aria-label="Navigation de pied de page" data-site-reveal>
            <h2>Navigation</h2>
            <div class="footer-link-groups">
                <div class="footer-link-group">
                    <h3 class="footer-group-title">Pages</h3>
                    <ul>
                        <li><a href="{{ route('home') }}">Accueil</a></li>
                        <li><a href="{{ route('catalog.index') }}">Catalogue</a></li>
                        <li><a href="{{ route('about.index') }}" @if(request()->routeIs('about.index')) aria-current="page" @endif>À propos</a></li>
                        <li><a href="{{ route('home') }}#trouver-title">Où nous trouver</a></li>
                        <li><a href="{{ route('group.index') }}" @if(request()->routeIs('group.index')) aria-current="page" @endif>Notre groupe</a></li>
                    </ul>
                </div>
            </div>
        </nav>

        <section class="footer-social-zone" aria-labelledby="footer-social-title" data-site-reveal>
            <h2 id="footer-social-title">Suivez-nous</h2>
            <ul class="footer-social-list">
                <li>
                    <a class="footer-social-link" href="https://www.facebook.com/sentraxofficial" target="_blank" rel="noopener noreferrer" aria-label="Facebook UPAC Electronics (nouvel onglet)">
                        <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="M13.6 21v-8h2.7l.4-3.1h-3.1V7.9c0-.9.25-1.5 1.55-1.5H17V3.6c-.3 0-1.3-.13-2.5-.13-2.5 0-4.2 1.5-4.2 4.3v2.1H7.6V13h2.7v8h3.3Z"/></svg>
                    </a>
                </li>
                <li>
                    <a class="footer-social-link" href="https://www.instagram.com/upac_electronics?fqnt=NHBhNzUxMWVkNzN0" target="_blank" rel="noopener noreferrer" aria-label="Instagram UPAC Electronics (nouvel onglet)">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true" focusable="false"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/></svg>
                    </a>
                </li>
                <li>
                    <a class="footer-social-link" href="https://www.tiktok.com/@upacelectronics?_r=1&_t=ZS-9Bdg8cYSLgq" target="_blank" rel="noopener noreferrer" aria-label="TikTok UPAC Electronics (nouvel onglet)">
                        <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="M16.4 2h-3v12.1a2.6 2.6 0 1 1-2.6-2.6c.3 0 .6.05.9.14V8.6a5.6 5.6 0 1 0 4.7 5.5V8.2a6.6 6.6 0 0 0 3.9 1.25V6.4A3.9 3.9 0 0 1 16.4 2Z"/></svg>
                    </a>
                </li>
                <li>
                    <a class="footer-social-link" href="https://www.linkedin.com/in/upac-electronics-684345383" target="_blank" rel="noopener noreferrer" aria-label="LinkedIn UPAC Electronics">
                        <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="M4.98 3.5a2.5 2.5 0 1 1 0 5 2.5 2.5 0 0 1 0-5ZM2.8 21V9.4h4.36V21H2.8Zm7.1 0V9.4h4.18v1.58h.06a4.58 4.58 0 0 1 4.12-1.86c4.4 0 5.21 2.9 5.21 6.67V21h-4.36v-4.83c0-1.15-.02-2.63-1.6-2.63-1.61 0-1.86 1.25-1.86 2.54V21h-4.35Z"/></svg>
                    </a>
                </li>
            </ul>
        </section>
    </div>

    <div class="footer-bottom" data-site-reveal="fade" data-site-reveal-delay="140">
        <div class="footer-legal">
            <span>N.I.F. : 099934046233580</span>
            <span>Capital social : 698 000 000,00 DA</span>
            <span>© 2026 UPAC Electronics — Tous droits réservés.</span>
        </div>
    </div>
</footer>
