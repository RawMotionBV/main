@php
    $title = $title ?? 'Why commanders enlist';
    $subtitle = $subtitle ?? null;
    $features = $features ?? [];
@endphp

<section class="py-16 sm:py-20 border-t border-gc-border/60">
    <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
        <div class="text-center max-w-2xl mx-auto">
            <h2 class="font-tactical text-3xl font-semibold text-gc-text sm:text-4xl">{{ $title }}</h2>
            @if ($subtitle)
                <p class="mt-4 text-gc-muted">{{ $subtitle }}</p>
            @endif
        </div>
        <ul class="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-3" role="list">
            @foreach ($features as $feature)
                <li class="gc-marketing-card">
                    <h3 class="font-tactical text-lg font-semibold text-gc-accent">{{ $feature['title'] }}</h3>
                    <p class="mt-2 text-sm text-gc-muted leading-relaxed">{{ $feature['description'] }}</p>
                </li>
            @endforeach
        </ul>
    </div>
</section>
