@props(['title', 'subtitle' => null, 'kicker' => null])

<header class="sticky top-0 z-30 border-b border-gc-border bg-gc-bg lg:static lg:z-auto gc-bridge-header">
    <div class="gc-page-wrap py-4">
        @if ($kicker)
            <p class="gc-label-tactical mb-1">{{ $kicker }}</p>
        @endif
        <div class="flex items-start justify-between gap-4">
            <div class="min-w-0 flex-1">
                <h1 class="gc-heading-page text-xl lg:text-2xl leading-tight">{{ $title }}</h1>
                @if ($subtitle)
                    <div class="font-sans text-xs text-gc-accent mt-1">{{ $subtitle }}</div>
                @endif
            </div>
            <div class="text-right font-sans text-xs text-gc-secondary gc-data shrink-0 hidden sm:block lg:hidden">
                {{ now()->format('H:i') }} UTC
            </div>
        </div>
        @if (isset($actions))
            <div class="mt-3">{{ $actions }}</div>
        @endif
    </div>
</header>
