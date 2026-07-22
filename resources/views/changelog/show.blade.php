@php
    use App\Services\Changelog\ChangelogCatalog;
@endphp
<x-commander-layout>
    <x-slot name="header">
        <header class="sticky top-0 z-10 border-b border-gc-border/80 bg-gc-bg backdrop-blur-md">
            <div class="gc-page-wrap py-4">
                <p class="font-mono text-[10px] uppercase tracking-[0.35em] text-gc-muted mb-1">{{ __('Patch notes') }}</p>
                <h1 class="text-xl font-semibold text-gc-text">{{ $release->title }}</h1>
                <p class="font-mono text-xs text-gc-muted mt-1">
                    {{ $release->version_label }} · {{ $release->release_date?->format('Y-m-d') }}
                </p>
            </div>
        </header>
    </x-slot>

    <div class="gc-page-wrap space-y-4 pt-4 pb-8">
        <article class="gc-panel gc-panel-body">
            @if ($release->summary)
                <p class="font-mono text-sm text-gc-text/90 leading-relaxed">{{ $release->summary }}</p>
            @endif

            @if ($groupedItems->isNotEmpty())
                <div class="@if ($release->summary) mt-6 @endif space-y-5">
                    @foreach ($categories as $category)
                        @if ($groupedItems->has($category))
                            <section>
                                <h2 class="font-mono text-[10px] uppercase text-gc-cyan/80">{{ ChangelogCatalog::categoryLabel($category) }}</h2>
                                <ul class="mt-2 space-y-2 list-disc list-inside font-mono text-xs text-gc-text/90">
                                    @foreach ($groupedItems->get($category) as $item)
                                        <li class="leading-relaxed">{{ $item->body }}</li>
                                    @endforeach
                                </ul>
                            </section>
                        @endif
                    @endforeach
                </div>
            @endif

            @if ($knownIssueItems->isNotEmpty() || filled($release->known_issues))
                <section class="mt-6 pt-4 border-t border-gc-border/60">
                    <h2 class="font-mono text-[10px] uppercase text-gc-warning">{{ __('Known issues') }}</h2>
                    <ul class="mt-2 space-y-1.5 list-disc list-inside font-mono text-xs text-gc-text/90">
                        @if (filled($release->known_issues))
                            @foreach (preg_split('/\r\n|\r|\n/', $release->known_issues) as $line)
                                @if (trim($line) !== '')
                                    <li>{{ trim($line) }}</li>
                                @endif
                            @endforeach
                        @endif
                        @foreach ($knownIssueItems as $item)
                            <li>{{ $item->body }}</li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </article>

        <a href="{{ route('changelog') }}" class="gc-btn-action w-full text-center block">
            {{ __('All updates') }}
        </a>
        <a href="{{ route('dashboard') }}" class="gc-btn-primary w-full text-center block">
            {{ __('Return to Command') }}
        </a>
    </div>
</x-commander-layout>
