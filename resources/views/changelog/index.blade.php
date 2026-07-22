<x-commander-layout>
    <x-slot name="header">
        <header class="sticky top-0 z-10 border-b border-gc-border/80 bg-gc-bg backdrop-blur-md">
            <div class="gc-page-wrap py-4">
                <p class="font-mono text-[10px] uppercase tracking-[0.35em] text-gc-muted mb-1">{{ __('Command log') }}</p>
                <h1 class="text-xl font-semibold text-gc-text">{{ __('What\'s new') }}</h1>
                <p class="font-mono text-xs text-gc-muted mt-1 leading-relaxed">
                    {{ __('Summary of features and updates shipped to Galactic Commander.') }}
                </p>
            </div>
        </header>
    </x-slot>

    <div class="gc-page-wrap space-y-4 pt-4 pb-8">
        @if ($latest)
            <article class="gc-panel gc-panel-body border border-gc-cyan/30 bg-gc-cyan/5">
                <p class="font-mono text-[10px] uppercase text-gc-cyan">{{ __('Latest release') }} · {{ $latest->version_label }}</p>
                <p class="font-mono text-[10px] uppercase text-gc-muted mt-1">{{ $latest->release_date?->format('Y-m-d') }}</p>
                <h2 class="font-semibold text-lg text-gc-text mt-2">
                    <a href="{{ route('changelog.show', $latest) }}" class="hover:text-gc-cyan transition-colors">{{ $latest->title }}</a>
                </h2>
                @if ($latest->summary)
                    <p class="font-mono text-xs text-gc-muted mt-2 leading-relaxed">{{ $latest->summary }}</p>
                @endif
                <a href="{{ route('changelog.show', $latest) }}" class="gc-btn-primary inline-block mt-4 text-center text-sm">
                    {{ __('Read patch notes') }}
                </a>
            </article>
        @endif

        @if (! empty($knownIssues))
            <section class="gc-panel gc-panel-body border-l-2 border-gc-warning">
                <h2 class="font-mono text-[10px] uppercase text-gc-warning">{{ __('Known issues') }}</h2>
                <p class="font-mono text-[10px] text-gc-muted mt-1">{{ __('Current build — latest published release') }}</p>
                <ul class="mt-3 space-y-1.5 list-disc list-inside font-mono text-xs text-gc-text/90">
                    @foreach ($knownIssues as $issue)
                        <li>{{ $issue }}</li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($releases->total() > 0)
            <h2 class="font-mono text-[10px] uppercase text-gc-muted pt-2">{{ __('Release archive') }}</h2>
            @foreach ($releases as $release)
                @continue($latest && $release->id === $latest->id)
                <article class="gc-panel gc-panel-body">
                    <p class="font-mono text-[10px] uppercase text-gc-cyan/80">
                        {{ $release->release_date?->format('Y-m-d') }} · {{ $release->version_label }}
                    </p>
                    <h3 class="font-semibold text-sm text-gc-text mt-1">
                        <a href="{{ route('changelog.show', $release) }}" class="hover:text-gc-cyan transition-colors">{{ $release->title }}</a>
                    </h3>
                    @if ($release->summary)
                        <p class="font-mono text-xs text-gc-muted mt-2 leading-relaxed">{{ $release->summary }}</p>
                    @endif
                </article>
            @endforeach
            <div>{{ $releases->links() }}</div>
        @else
            @forelse ($legacyEntries as $entry)
                <article class="gc-panel gc-panel-body">
                    <p class="font-mono text-[10px] uppercase text-gc-cyan/80">{{ $entry['date'] ?? '' }}</p>
                    <h2 class="font-semibold text-sm text-gc-text mt-1">{{ $entry['title'] ?? '' }}</h2>
                    @if (! empty($entry['items']))
                        <ul class="mt-2 space-y-1.5 list-disc list-inside font-mono text-xs text-gc-muted leading-relaxed">
                            @foreach ($entry['items'] as $item)
                                <li class="text-gc-text/90">{{ $item }}</li>
                            @endforeach
                        </ul>
                    @endif
                </article>
            @empty
                <x-empty-state
                    :title="__('No entries yet')"
                    :body="__('Updates will be listed here as the game evolves.')"
                    icon="?"
                />
            @endforelse
        @endif

        <a href="{{ route('dashboard') }}" class="gc-btn-primary w-full text-center block">
            {{ __('Return to Command') }}
        </a>
    </div>
</x-commander-layout>
