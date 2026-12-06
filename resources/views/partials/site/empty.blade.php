@props(['title', 'message', 'ctaHref' => null, 'ctaLabel' => null])
<div class="empty-state">
    <span class="empty-icon" aria-hidden="true">
        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
            <rect x="5" y="5" width="14" height="14" rx="2"/>
            <path d="M5 10h14M10 5v14"/>
        </svg>
    </span>
    <h3>{{ $title }}</h3>
    <p>{{ $message }}</p>
    @if ($ctaHref && $ctaLabel)
        <a class="btn btn-outline" href="{{ $ctaHref }}">{{ $ctaLabel }}</a>
    @endif
</div>
