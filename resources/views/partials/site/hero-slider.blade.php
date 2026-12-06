@php
    $adminHero = $heroMedia ?? null;
    if ($adminHero) {
        $slides = collect([[
            'type' => $adminHero->type,
            'src' => route('media.hero.show', $adminHero),
            'alt' => $adminHero->alt ?: 'Présentation UPAC Electronics',
            'poster' => null,
        ]]);
    } else {
        $slides = collect(config('site.hero.slides', []))
            ->filter(fn ($slide) => is_array($slide)
                && in_array($slide['type'] ?? null, ['video', 'image'], true)
                && filled($slide['src'] ?? null)
                && is_file(public_path((string) $slide['src'])))
            ->take(6)
            ->values();
    }
    $isFullBleedHero = $slides->isNotEmpty();
    $heroPlaybackBase = config('site.hero.video_playback_base_url');
    $heroPlaybackBase = is_string($heroPlaybackBase) ? trim($heroPlaybackBase) : '';
    $heroPlaybackBaseValid = '';
    if ($heroPlaybackBase !== '') {
        $heroPlaybackParts = parse_url($heroPlaybackBase);
        if (is_array($heroPlaybackParts)
            && isset($heroPlaybackParts['scheme'], $heroPlaybackParts['host'])
            && in_array(strtolower((string) $heroPlaybackParts['scheme']), ['http', 'https'], true)
            && (string) $heroPlaybackParts['host'] !== ''
            && !isset($heroPlaybackParts['user'])
            && !isset($heroPlaybackParts['pass'])
            && !isset($heroPlaybackParts['query'])
            && !isset($heroPlaybackParts['fragment'])
            && (!request()->secure() || strtolower((string) $heroPlaybackParts['scheme']) === 'https')) {
            $heroPlaybackBaseValid = rtrim($heroPlaybackBase, '/');
        }
    }
    $heroVideoSrc = static function ($source) use ($heroPlaybackBaseValid) {
        $source = (string) $source;

        if (str_starts_with($source, 'http://') || str_starts_with($source, 'https://')) {
            return $source;
        }

        if ($heroPlaybackBaseValid !== '') {
            return $heroPlaybackBaseValid.'/'.implode('/', array_map('rawurlencode', explode('/', ltrim($source, '/'))));
        }

        return asset($source);
    };
@endphp
<section class="hero-band{{ $isFullBleedHero ? ' hero-band--video' : '' }}" aria-label="Mise en avant">
    @if ($slides->isEmpty())
        <div class="hero-banner band-full">
            <div class="hero-banner-inner">
                <div class="hero-banner-copy">
                    <p class="eyebrow eyebrow--pale eyebrow--hero">Électroménager &amp; appareils domestiques</p>
                    <h1>L’excellence<br>au cœur de votre maison.</h1>
                    <p class="hero-sub">Découvrez un univers d’électroménager pensé pour votre quotidien.</p>
                    <div class="hero-cta">
                        <a class="btn-editorial" href="{{ route('catalog.index') }}"><span class="btn-editorial-label">Découvrir le catalogue</span><svg class="btn-editorial-icon" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17L17 7"/><path d="M8 7h9v9"/></svg></a>
                    </div>
                </div>
                <div class="hero-banner-visual" aria-hidden="true">
                    <svg class="hero-illustration" viewBox="0 0 560 360" fill="none" stroke="#FFFFFF" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" focusable="false">
                        <circle cx="290" cy="180" r="148" opacity="0.3"/>
                        <circle cx="290" cy="180" r="196" opacity="0.14"/>
                        <rect x="52" y="64" width="106" height="238" rx="10"/>
                        <path d="M52 152h106M90 88v36M90 176v28"/>
                        <rect x="216" y="100" width="146" height="202" rx="10"/>
                        <path d="M216 132h146"/>
                        <circle cx="289" cy="216" r="52"/>
                        <circle cx="289" cy="216" r="18"/>
                        <path d="M271 196c10-8 26-8 36 0" opacity="0.6"/>
                        <rect x="420" y="122" width="102" height="180" rx="10"/>
                        <path d="M420 158h102M438 140h10M456 140h10"/>
                        <rect x="438" y="182" width="66" height="72" rx="6"/>
                        <circle cx="548" cy="70" r="4" fill="#FFFFFF" stroke="none" opacity="0.55"/>
                        <circle cx="40" cy="40" r="4" fill="#FFFFFF" stroke="none" opacity="0.4"/>
                        <circle cx="536" cy="330" r="5" fill="#FFFFFF" stroke="none" opacity="0.35"/>
                    </svg>
                </div>
            </div>
        </div>
    @elseif ($slides->count() === 1)
        @php $slide = $slides->first(); @endphp
        <div class="hero-slider {{ $slide['type'] === 'video' ? 'has-video' : '' }}">
            @if ($slide['type'] === 'video')
                <video class="hero-media" autoplay muted loop playsinline preload="metadata" data-hero-video @if (filled($slide['poster'] ?? null) && is_file(public_path((string) $slide['poster']))) poster="{{ asset($slide['poster']) }}" @endif aria-label="Présentation UPAC Electronics">
                    <source src="{{ $heroVideoSrc($slide['src']) }}" type="video/mp4">
                </video>
                <div class="hero-video-copy hero-banner-copy">
                    <p class="eyebrow eyebrow--pale eyebrow--hero">Électroménager &amp; appareils domestiques</p>
                    <h1>L’excellence<br>au cœur de votre maison.</h1>
                    <p class="hero-sub">Découvrez un univers d’électroménager pensé pour votre quotidien.</p>
                    <div class="hero-cta">
                        <a class="btn-editorial" href="{{ route('catalog.index') }}"><span class="btn-editorial-label">Découvrir le catalogue</span><svg class="btn-editorial-icon" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17L17 7"/><path d="M8 7h9v9"/></svg></a>
                    </div>
                </div>
            @else
                <img class="hero-media" src="{{ asset($slide['src']) }}" alt="{{ $slide['alt'] ?? 'Présentation UPAC Electronics' }}">
            @endif
        </div>
    @else
        <div class="hero-carousel" data-hero-carousel>
            @foreach ($slides as $slide)
                <input class="hero-slide-state" type="radio" name="hero-slide" id="hero-slide-{{ $loop->iteration }}" @checked($loop->first) aria-label="Aller à la diapositive {{ $loop->iteration }}">
            @endforeach
            <div class="hero-track">
                @foreach ($slides as $slide)
                    <div class="hero-slide" id="hero-slide-panel-{{ $loop->iteration }}">
                        @if ($slide['type'] === 'video')
                            <video class="hero-media" data-hero-video autoplay muted loop playsinline preload="metadata" @if (filled($slide['poster'] ?? null) && is_file(public_path((string) $slide['poster']))) poster="{{ asset($slide['poster']) }}" @endif aria-label="Présentation UPAC Electronics">
                                <source src="{{ $heroVideoSrc($slide['src']) }}" type="video/mp4">
                            </video>
                        @else
                            <img class="hero-media" src="{{ asset($slide['src']) }}" alt="{{ $slide['alt'] ?? 'Présentation UPAC Electronics' }}">
                        @endif
                        <label class="hero-arrow hero-arrow--prev" for="hero-slide-{{ $loop->iteration === 1 ? $slides->count() : $loop->iteration - 1 }}">
                            <span aria-hidden="true">‹</span><span class="visually-hidden">Diapositive précédente</span>
                        </label>
                        <label class="hero-arrow hero-arrow--next" for="hero-slide-{{ $loop->iteration === $slides->count() ? 1 : $loop->iteration + 1 }}">
                            <span aria-hidden="true">›</span><span class="visually-hidden">Diapositive suivante</span>
                        </label>
                    </div>
                @endforeach
            </div>
            <div class="hero-video-copy hero-banner-copy">
                <p class="eyebrow eyebrow--pale eyebrow--hero">Électroménager &amp; appareils domestiques</p>
                <h1>L’excellence<br>au cœur de votre maison.</h1>
                <p class="hero-sub">Découvrez un univers d’électroménager pensé pour votre quotidien.</p>
                <div class="hero-cta">
                    <a class="btn-editorial" href="{{ route('catalog.index') }}"><span class="btn-editorial-label">Découvrir le catalogue</span><svg class="btn-editorial-icon" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17L17 7"/><path d="M8 7h9v9"/></svg></a>
                </div>
            </div>
            <div class="hero-dots">
                @foreach ($slides as $slide)
                    <label class="hero-dot" for="hero-slide-{{ $loop->iteration }}">
                        <span class="visually-hidden">Diapositive {{ $loop->iteration }}</span>
                    </label>
                @endforeach
            </div>
        </div>
    @endif
</section>
<script>
    (function () {
        'use strict';

        var carousels = document.querySelectorAll('[data-hero-carousel]');
        if (!carousels.length) { return; }

        var reduceQuery = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : null;

        function init(carousel) {
            var video = carousel.querySelector('video[data-hero-video]');
            if (!video) { return; }

            var slides = carousel.querySelectorAll('.hero-slide');
            var states = carousel.querySelectorAll('.hero-slide-state');
            var videoSlide = video.closest ? video.closest('.hero-slide') : null;
            var videoIndex = Array.prototype.indexOf.call(slides, videoSlide);

            function reduced() {
                return !!(reduceQuery && reduceQuery.matches);
            }

            function active() {
                return videoIndex < 0 || (states[videoIndex] && states[videoIndex].checked);
            }

            function sync() {
                if (!active() || reduced()) {
                    video.pause();
                    return;
                }

                var playback = video.play();
                if (playback && typeof playback.catch === 'function') {
                    playback.catch(function () {});
                }
            }

            if (reduced()) {
                video.removeAttribute('autoplay');
            }

            Array.prototype.forEach.call(states, function (state) {
                state.addEventListener('change', sync);
            });

            if (reduceQuery) {
                var onMotionChange = function () {
                    if (reduced()) {
                        video.removeAttribute('autoplay');
                    }
                    sync();
                };

                if (typeof reduceQuery.addEventListener === 'function') {
                    reduceQuery.addEventListener('change', onMotionChange);
                } else if (typeof reduceQuery.addListener === 'function') {
                    reduceQuery.addListener(onMotionChange);
                }
            }

            sync();
        }

        Array.prototype.forEach.call(carousels, init);
    })();

    (function () {
        'use strict';

        var video = document.querySelector('.hero-slider.has-video video[data-hero-video]');
        if (!video) { return; }

        var reduceQuery = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : null;

        function reduced() {
            return !!(reduceQuery && reduceQuery.matches);
        }

        function sync() {
            if (reduced()) {
                video.removeAttribute('autoplay');
                video.pause();
                return;
            }

            if (video.paused) {
                var playback = video.play();
                if (playback && typeof playback.catch === 'function') {
                    playback.catch(function () {});
                }
            }
        }

        if (reduced()) {
            video.removeAttribute('autoplay');
        }

        if (reduceQuery) {
            var onMotionChange = function () {
                if (reduced()) {
                    video.removeAttribute('autoplay');
                }
                sync();
            };

            if (typeof reduceQuery.addEventListener === 'function') {
                reduceQuery.addEventListener('change', onMotionChange);
            } else if (typeof reduceQuery.addListener === 'function') {
                reduceQuery.addListener(onMotionChange);
            }
        }

        sync();
    })();
</script>
