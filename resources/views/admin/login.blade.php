<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="description" content="UPAC Electronics — Connexion à l'espace d'administration du catalogue.">
    <title>Sign In · Administration — UPAC Electronics</title>
    <style>
        :root {
            --bg: #0B0E12;
            --bg-2: #131820;
            --panel: #161B24;
            --panel-edge: rgba(245, 200, 110, 0.22);
            --ink: #F7F3EA;
            --muted: #B4AC9D;
            --amber: #F5C86E;
            --amber-deep: #E8B54F;
            --amber-hot: #FFD98A;
            --cord: #D9A94F;
            --cord-deep: #8A5E1F;
            --red: #C81018;
            --red-soft: rgba(200, 16, 24, 0.16);
            --font-title: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        html, body { height: 100%; }
        body {
            min-height: 100vh;
            overflow-x: hidden;
            background: var(--bg);
            color: var(--ink);
            font-family: "Manrope", "Segoe UI", system-ui, -apple-system, sans-serif;
            -webkit-font-smoothing: antialiased;
        }
        :focus-visible { outline: 2px solid var(--amber); outline-offset: 3px; border-radius: 4px; }

        /* ===================== Scène ===================== */
        .scene {
            position: relative;
            min-height: 100vh;
            display: grid;
            grid-template-columns: minmax(0, 1.05fr) minmax(0, 0.95fr);
            align-items: center;
            gap: clamp(1.5rem, 4vw, 4rem);
            padding: clamp(1.5rem, 4vw, 4rem);
            overflow: hidden;
            background:
                radial-gradient(1200px 800px at 18% -10%, rgba(245, 200, 110, 0.10), transparent 55%),
                radial-gradient(1000px 700px at 110% 120%, rgba(65, 90, 130, 0.25), transparent 60%),
                var(--bg);
        }

        /* halo ambiant global (lampe allumée) */
        .ambient {
            position: absolute;
            inset: 0;
            pointer-events: none;
            background: radial-gradient(closest-side at 32% 42%, rgba(255, 214, 130, 0.22), rgba(255, 214, 130, 0.06) 45%, transparent 75%);
            transition: opacity 0.8s ease;
            opacity: 1;
        }

        /* ===================== Lampe ===================== */
        .lamp-zone {
            position: relative;
            display: grid;
            justify-items: center;
            align-content: center;
            min-height: 420px;
            user-select: none;
        }

        .lamp {
            position: relative;
            width: clamp(260px, 30vw, 380px);
            height: clamp(340px, 38vw, 460px);
        }

        /* cône de lumière (vers le bas) */
        .light-cone {
            position: absolute;
            left: 50%;
            top: 34%;
            width: 150%;
            height: 130%;
            transform: translateX(-50%);
            background: linear-gradient(180deg, rgba(255, 222, 140, 0.50) 0%, rgba(255, 222, 140, 0.18) 34%, rgba(255, 222, 140, 0.04) 68%, transparent 88%);
            clip-path: polygon(41% 0, 59% 0, 100% 100%, 0 100%);
            filter: blur(6px);
            pointer-events: none;
            opacity: 1;
            transition: opacity 0.8s ease;
        }

        /* halo du bulbe */
        .bulb-glow {
            position: absolute;
            left: 50%;
            top: 33%;
            width: 46%;
            aspect-ratio: 1;
            transform: translate(-50%, -50%);
            background: radial-gradient(circle, rgba(255, 240, 190, 0.95) 0%, rgba(255, 214, 120, 0.55) 38%, rgba(255, 214, 120, 0) 72%);
            pointer-events: none;
            opacity: 1;
            transition: opacity 0.8s ease;
        }

        /* socle */
        .lamp-base {
            position: absolute;
            bottom: 4%;
            left: 50%;
            transform: translateX(-50%);
            width: 56%;
            height: 9%;
            min-height: 34px;
            background: linear-gradient(180deg, #2B2B2E 0%, #17171A 55%, #050506 100%);
            border-radius: 50% / 100%;
            border: 1px solid rgba(255, 255, 255, 0.06);
            box-shadow: 0 18px 50px rgba(0, 0, 0, 0.65), inset 0 6px 10px rgba(255, 255, 255, 0.07);
        }
        .lamp-base::after {
            content: "";
            position: absolute;
            left: 14%;
            right: 14%;
            top: 22%;
            height: 30%;
            border-radius: 50%;
            background: radial-gradient(ellipse at center, rgba(255, 255, 255, 0.10), transparent 70%);
        }

        /* pied */
        .lamp-pole {
            position: absolute;
            bottom: 10%;
            left: 50%;
            transform: translateX(-50%);
            width: 3.2%;
            min-width: 10px;
            height: 30%;
            background: linear-gradient(90deg, #3A3A3E 0%, #17171A 50%, #050506 100%);
            border-radius: 6px;
            box-shadow: 2px 0 4px rgba(255, 255, 255, 0.05) inset;
        }

        /* abat-jour (trapèze) */
        .shade {
            position: absolute;
            top: 8%;
            left: 50%;
            transform: translateX(-50%);
            width: 72%;
            height: 26%;
            clip-path: polygon(22% 0, 78% 0, 100% 100%, 0 100%);
            background: linear-gradient(180deg, #26262A 0%, #141417 55%, #050506 100%);
            border: 1px solid rgba(255, 255, 255, 0.05);
        }
        .shade::before {
            content: "";
            position: absolute;
            inset: 0;
            clip-path: polygon(22% 0, 78% 0, 81% 12%, 19% 12%);
            background: linear-gradient(180deg, rgba(255, 255, 255, 0.10), transparent);
        }
        .shade::after {
            content: "";
            position: absolute;
            left: 0;
            right: 0;
            bottom: 0;
            height: 22%;
            background: linear-gradient(180deg, transparent, rgba(255, 214, 130, 0.38));
        }

        /* calotte */
        .lamp-crown {
            position: absolute;
            top: 4.5%;
            left: 50%;
            transform: translateX(-50%);
            width: 18%;
            height: 3.5%;
            background: linear-gradient(180deg, #3C3C40, #17171A);
            border-radius: 8px 8px 0 0;
        }

        /* bulbe */
        .bulb {
            position: absolute;
            top: 30.5%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 15%;
            aspect-ratio: 1;
            border-radius: 50%;
            background: radial-gradient(circle at 42% 38%, #FFF8DC, #FFDE8A 55%, #E8B54F 100%);
            box-shadow: 0 0 40px 8px rgba(255, 222, 140, 0.75), inset -6px -8px 14px rgba(160, 96, 10, 0.55);
            transition: background 0.6s ease, box-shadow 0.6s ease;
        }

        /* cordelette dorée interactive */
        .cord-wrap {
            position: absolute;
            top: 34%;
            left: 61%;
            width: 90px;
            height: 46%;
            transform-origin: top center;
            cursor: pointer;
            background: none;
            border: none;
            padding: 0;
            z-index: 3;
        }
        .cord-svg { width: 100%; height: 100%; overflow: visible; }
        .cord-line {
            fill: none;
            stroke: url(#cordGradient);
            stroke-width: 4.5;
            stroke-linecap: round;
            filter: drop-shadow(0 2px 2px rgba(0, 0, 0, 0.6));
        }
        .cord-ring {
            fill: url(#ringGradient);
            stroke: var(--cord-deep);
            stroke-width: 2;
            filter: drop-shadow(0 2px 2px rgba(0, 0, 0, 0.65));
        }
        .cord-wrap:hover .cord-svg,
        .cord-wrap:focus-visible .cord-svg { animation: cordSway 1.6s ease-in-out infinite; }
        .cord-wrap.pluck .cord-svg { animation: cordPluck 0.9s ease-in-out; }
        @keyframes cordSway {
            0%, 100% { transform: rotate(-3.5deg); }
            50% { transform: rotate(3.5deg); }
        }
        @keyframes cordPluck {
            0% { transform: rotate(0deg); }
            20% { transform: rotate(9deg); }
            45% { transform: rotate(-8deg); }
            70% { transform: rotate(4deg); }
            100% { transform: rotate(0deg); }
        }

        /* bureau / reflet */
        .desk {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 13%;
            background: linear-gradient(180deg, transparent, rgba(255, 214, 130, 0.09) 65%, rgba(255, 214, 130, 0.16));
            pointer-events: none;
            transition: opacity 0.8s ease;
        }

        .lamp-hint {
            margin-top: 0.25rem;
            font-size: 0.74rem;
            letter-spacing: 0.08em;
            color: var(--muted);
            text-transform: uppercase;
            opacity: 0.85;
            white-space: nowrap;
            text-align: center;
        }
        .lamp-hint strong { color: var(--amber); font-weight: 700; }

        /* ===================== État lampe éteinte ===================== */
        .scene[data-lamp="off"] .ambient { opacity: 0.12; }
        .scene[data-lamp="off"] .light-cone { opacity: 0; }
        .scene[data-lamp="off"] .bulb-glow { opacity: 0.06; }
        .scene[data-lamp="off"] .bulb { background: radial-gradient(circle at 42% 38%, #3A3A3E, #222226 60%, #121214 100%); box-shadow: none; }
        .scene[data-lamp="off"] .shade::after { background: linear-gradient(180deg, transparent, rgba(255, 255, 255, 0.05)); }
        .scene[data-lamp="off"] .desk { opacity: 0; }
        .scene[data-lamp="off"] .panel-card {
            border-color: rgba(255, 255, 255, 0.07);
            box-shadow: 0 30px 80px rgba(0, 0, 0, 0.75);
            background: linear-gradient(168deg, #12151B 0%, #0E1116 100%);
        }
        .scene[data-lamp="off"] .panel-card .field input,
        .scene[data-lamp="off"] .panel-card .field input::placeholder { color: #6F6B63; }

        /* ===================== Panneau Sign In ===================== */
        .panel-zone { display: grid; justify-items: center; }
        .panel-card {
            width: min(440px, 100%);
            border: 1px solid var(--panel-edge);
            border-radius: 20px;
            padding: clamp(1.6rem, 2.5vw, 2.4rem);
            background: linear-gradient(168deg, rgba(35, 41, 53, 0.92) 0%, rgba(18, 21, 28, 0.96) 100%);
            box-shadow: 0 30px 80px rgba(0, 0, 0, 0.6), inset 0 1px 0 rgba(255, 255, 255, 0.06);
            backdrop-filter: blur(6px);
            transition: border-color 0.8s ease, background 0.8s ease, box-shadow 0.8s ease;
        }
        .kicker {
            font-size: 0.68rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.18em;
            color: var(--amber);
            display: flex;
            align-items: center;
            gap: 0.6rem;
            margin-bottom: 0.9rem;
        }
        .kicker::before {
            content: "";
            width: 1.4rem;
            height: 2px;
            background: var(--amber);
            border-radius: 2px;
        }
        h1.signin-title {
            font-family: var(--font-title);
            font-weight: 600;
            font-size: clamp(2.1rem, 4.5vw, 2.9rem);
            line-height: 1.05;
            color: var(--ink);
            margin-bottom: 0.4rem;
        }
        .signin-sub { color: var(--muted); font-size: 0.92rem; margin-bottom: 1.4rem; }

        .field { display: grid; gap: 0.35rem; margin-bottom: 0.95rem; }
        .field label { font-size: 0.78rem; font-weight: 700; letter-spacing: 0.04em; color: #D8D2C4; }
        .field input {
            width: 100%;
            min-height: 48px;
            padding: 0.7rem 0.85rem;
            border-radius: 10px;
            border: 1.5px solid rgba(255, 255, 255, 0.14);
            background: rgba(0, 0, 0, 0.35);
            color: var(--ink);
            font-size: 0.96rem;
            font-family: inherit;
            transition: border-color 0.15s ease, box-shadow 0.15s ease, background 0.15s ease;
        }
        .field input::placeholder { color: #7E786C; }
        .field input:hover { border-color: rgba(255, 255, 255, 0.22); }
        .field input:focus {
            outline: none;
            border-color: var(--amber);
            box-shadow: 0 0 0 3px rgba(245, 200, 110, 0.22);
            background: rgba(0, 0, 0, 0.45);
        }

        .remember {
            display: flex;
            align-items: center;
            gap: 0.55rem;
            font-size: 0.85rem;
            color: var(--muted);
            margin: 0.2rem 0 1.3rem;
            cursor: pointer;
            width: max-content;
        }
        .remember input {
            appearance: none;
            width: 18px; height: 18px;
            border-radius: 5px;
            border: 1.5px solid rgba(255, 255, 255, 0.25);
            background: rgba(0, 0, 0, 0.35);
            cursor: pointer;
            display: grid;
            place-items: center;
            transition: border-color 0.15s ease, background 0.15s ease;
        }
        .remember input:checked { background: var(--amber); border-color: var(--amber); }
        .remember input:checked::after {
            content: "✓";
            font-size: 12px;
            font-weight: 800;
            color: #231600;
            line-height: 1;
        }

        .btn-signin {
            width: 100%;
            min-height: 50px;
            border: none;
            border-radius: 12px;
            font-size: 0.95rem;
            font-weight: 800;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #241300;
            cursor: pointer;
            background: linear-gradient(180deg, var(--amber-hot) 0%, var(--amber) 45%, var(--amber-deep) 100%);
            box-shadow: 0 10px 30px rgba(245, 200, 110, 0.35), inset 0 1px 0 rgba(255, 255, 255, 0.65);
            transition: transform 0.15s ease, box-shadow 0.15s ease, filter 0.15s ease;
        }
        .btn-signin:hover { transform: translateY(-1px); box-shadow: 0 14px 36px rgba(245, 200, 110, 0.45), inset 0 1px 0 rgba(255, 255, 255, 0.65); filter: brightness(1.03); }
        .btn-signin:active { transform: translateY(1px); }

        .login-alert {
            margin-bottom: 1rem;
            padding: 0.7rem 0.85rem;
            border-radius: 10px;
            border: 1px solid rgba(200, 16, 24, 0.55);
            background: var(--red-soft);
            color: #FFB4B4;
            font-size: 0.86rem;
        }
        .login-alert ul { margin: 0.35rem 0 0 1.1rem; }

        .panel-foot {
            margin-top: 1.1rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            font-size: 0.75rem;
            color: var(--muted);
        }
        .panel-foot a { color: var(--amber); font-weight: 600; }
        .panel-foot a:hover { text-decoration: underline; }

        /* ===================== Responsive ===================== */
        @media (max-width: 1023px) {
            .scene { grid-template-columns: 1fr; gap: 1.25rem; padding: 1.25rem 1rem 2rem; }
            .lamp-zone { min-height: 340px; order: 0; }
            .lamp { width: min(240px, 64vw); height: min(320px, 60vw); }
            .lamp-hint { display: none; }
            .panel-zone { order: 1; }
        }

        @media (prefers-reduced-motion: reduce) {
            .cord-wrap:hover .cord-svg,
            .cord-wrap:focus-visible .cord-svg,
            .cord-wrap.pluck .cord-svg { animation: none; }
            * { transition-duration: 0.01ms !important; }
        }
    </style>
</head>
<body>
    <div class="scene" data-lamp="on" id="lamp-scene">
        <div class="ambient" aria-hidden="true"></div>
        <div class="desk" aria-hidden="true"></div>

        {{-- Lampe noire, cordelette dorée --}}
        <div class="lamp-zone" aria-hidden="false">
            <div class="lamp" role="presentation">
                <div class="light-cone" aria-hidden="true"></div>
                <div class="bulb-glow" aria-hidden="true"></div>
                <div class="lamp-crown" aria-hidden="true"></div>
                <div class="shade" aria-hidden="true"></div>
                <div class="bulb" aria-hidden="true"></div>
                <div class="lamp-pole" aria-hidden="true"></div>
                <div class="lamp-base" aria-hidden="true"></div>

                <button type="button" class="cord-wrap" id="cord-toggle" aria-label="Allumer ou éteindre la lampe" aria-pressed="true">
                    <svg class="cord-svg" viewBox="0 0 90 260" aria-hidden="true">
                        <defs>
                            <linearGradient id="cordGradient" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0" stop-color="#F2C86B"/>
                                <stop offset="0.5" stop-color="#D9A94F"/>
                                <stop offset="1" stop-color="#9A6B25"/>
                            </linearGradient>
                            <radialGradient id="ringGradient" cx="0.4" cy="0.35" r="1">
                                <stop offset="0" stop-color="#FFE9A8"/>
                                <stop offset="0.55" stop-color="#D9A94F"/>
                                <stop offset="1" stop-color="#6E4A12"/>
                            </radialGradient>
                        </defs>
                        <path class="cord-line" d="M 8 0 C 26 52, 44 78, 46 116 C 47.5 142, 36 158, 30 178"/>
                        <circle class="cord-ring" cx="29" cy="196" r="17"/>
                        <circle cx="29" cy="196" r="6.5" fill="#0B0E12" opacity="0.55"/>
                    </svg>
                </button>
            </div>
            <p class="lamp-hint"><strong>Tirez sur la cordelette</strong> pour allumer · éteindre</p>
        </div>

        {{-- Panneau Sign In (Sign In uniquement) --}}
        <div class="panel-zone">
            <div class="panel-card">
                <p class="kicker">UPAC Electronics · Administration</p>
                <h1 class="signin-title">Sign In</h1>
                <p class="signin-sub">Connectez-vous pour gérer le catalogue, les produits et les contenus.</p>

                @if ($errors->any())
                    <div class="login-alert" role="alert">
                        <strong>Veuillez vérifier vos identifiants.</strong>
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                @if (session('status'))
                    <div class="login-alert" role="status" style="border-color: rgba(245,200,110,0.4); background: rgba(245,200,110,0.12); color: #FFE9B0;">{{ session('status') }}</div>
                @endif

                <form action="{{ route('admin.login') }}" method="POST" autocomplete="on">
                    @csrf
                    <div class="field">
                        <label for="email">Username</label>
                        <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="vous@upac.dz" required autofocus autocomplete="username">
                    </div>
                    <div class="field">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" placeholder="••••••••" required autocomplete="current-password">
                    </div>
                    <label class="remember">
                        <input type="checkbox" name="remember" value="1">
                        Remember Me
                    </label>
                    <button type="submit" class="btn-signin">Sign In</button>
                </form>

                <div class="panel-foot">
                    <span>Accès réservé aux administrateurs</span>
                    <a href="{{ route('home') }}">← Retour au site</a>
                </div>
            </div>
        </div>
    </div>

    <script>
        (function () {
            var scene = document.getElementById('lamp-scene');
            var toggle = document.getElementById('cord-toggle');
            if (!scene || !toggle) { return; }

            function setLamp(on) {
                scene.dataset.lamp = on ? 'on' : 'off';
                toggle.setAttribute('aria-pressed', on ? 'true' : 'false');
            }
            function pluck() {
                toggle.classList.remove('pluck');
                void toggle.offsetWidth;
                toggle.classList.add('pluck');
            }
            toggle.addEventListener('click', function () {
                setLamp(scene.dataset.lamp !== 'on');
                pluck();
            });
            toggle.addEventListener('animationend', function (e) {
                if (e.animationName === 'cordPluck') { toggle.classList.remove('pluck'); }
            });
        })();
    </script>
</body>
</html>
