@php
    $headline = $headline ?? '';
    $subheadline = $subheadline ?? '';
    $ctaLabel = $ctaLabel ?? 'Play Now';
    $ctaSecondaryLabel = $ctaSecondaryLabel ?? null;
    $ctaSecondaryHref = $ctaSecondaryHref ?? null;
    $compact = $compact ?? false;
@endphp

<section class="{{ $compact ? 'py-12 sm:py-16' : 'py-16 sm:py-24' }} relative overflow-hidden">
    <div class="pointer-events-none absolute inset-0 gc-hero-glow" aria-hidden="true"></div>
    <div class="relative mx-auto max-w-6xl px-4 sm:px-6 lg:px-8 text-center">
        <h1 class="font-tactical text-4xl font-bold tracking-tight text-gc-text sm:text-5xl lg:text-6xl">
            {{ $headline }}
        </h1>
        @if ($subheadline)
            <p class="mx-auto mt-6 max-w-2xl text-lg text-gc-secondary sm:text-xl">
                {{ $subheadline }}
            </p>
        @endif
        <div class="mt-10 flex flex-col items-center justify-center gap-4 sm:flex-row">
            @auth
                <a href="{{ route('dashboard') }}" class="gc-btn-cta shadow-gc-glow">
                    {{ $ctaLabel }}
                </a>
            @else
                <a href="{{ route('register') }}" class="gc-btn-cta shadow-gc-glow">
                    {{ $ctaLabel }}
                </a>
                <a href="{{ route('login') }}" class="gc-btn-outline">
                    Log in
                </a>
            @endauth
            @if ($ctaSecondaryLabel && $ctaSecondaryHref)
                <a href="{{ $ctaSecondaryHref }}" class="inline-flex items-center justify-center text-base font-medium text-gc-accent hover:text-gc-accent-hover transition-colors">
                    {{ $ctaSecondaryLabel }} &rarr;
                </a>
            @endif
        </div>
    </div>
</section>
