@php
    $title = $title ?? 'Ready to take command?';
    $body = $body ?? 'Join the next seasonal round and carve your name into the sector charts.';
@endphp

<section class="py-16 sm:py-20" aria-labelledby="cta-heading">
    <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
        <div class="gc-panel gc-panel-hud border-gc-accent/30 px-6 py-12 text-center sm:px-12">
            <h2 id="cta-heading" class="font-tactical text-2xl font-semibold text-gc-text sm:text-3xl">{{ $title }}</h2>
            <p class="mx-auto mt-4 max-w-xl text-gc-muted">{{ $body }}</p>
            <div class="mt-8 flex flex-col items-center justify-center gap-4 sm:flex-row">
                @auth
                    <a href="{{ route('dashboard') }}" class="gc-btn-cta">
                        Play Now
                    </a>
                @else
                    <a href="{{ route('register') }}" class="gc-btn-cta">
                        Sign up free
                    </a>
                    <a href="{{ route('marketing.how-it-works') }}" class="inline-flex font-medium text-gc-accent hover:text-gc-accent-hover">
                        See how rounds work &rarr;
                    </a>
                @endauth
            </div>
        </div>
    </div>
</section>
