@php
    $formatDuration = function (int $seconds): string {
        if ($seconds >= 3600) {
            return __(':h h', ['h' => number_format($seconds / 3600, 1)]);
        }
        if ($seconds >= 60) {
            return __(':m min', ['m' => (int) ceil($seconds / 60)]);
        }

        return __(':s s', ['s' => $seconds]);
    };
@endphp

<x-commander-layout>
    <x-slot name="header">
        <header class="sticky top-0 z-10 border-b border-gc-border bg-gc-bg lg:static gc-bridge-header">
            <div class="gc-page-wrap py-4">
                <p class="font-mono text-[10px] uppercase tracking-[0.35em] text-gc-muted mb-1">{{ __('Command R&D') }}</p>
                <h1 class="text-xl font-semibold text-gc-text">{{ __('Research') }}</h1>
            </div>
        </header>
    </x-slot>

    <div class="gc-page-wrap gc-desktop-subpage space-y-5">
        @if (session('status'))
            <p class="gc-panel gc-panel-compact text-sm text-gc-success">{{ session('status') }}</p>
        @endif

        @if ($errors->any())
            <div class="gc-panel gc-panel-compact text-sm text-gc-warning">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <x-research-queue-command-panel :queue="$researchQueue" />

        @forelse ($categoryBlocks as $block)
            <section class="gc-research-block gc-panel gc-panel-compact">
                <header class="gc-research-block__head">
                    <h2 class="gc-research-block__title">{{ $block['name'] }}</h2>
                    @if (! empty($block['description']))
                        <p class="gc-research-block__desc">{{ $block['description'] }}</p>
                    @endif
                </header>

                @if (($block['layout'] ?? 'default') === 'defense_tree' && ! empty($block['branches']))
                    <div class="gc-research-defense-tree space-y-5">
                        @foreach ($block['branches'] as $branch)
                            <div class="gc-research-branch">
                                <header class="gc-research-branch__head">
                                    <h3 class="gc-research-branch__title">{{ $branch['name'] }}</h3>
                                    @if (! empty($branch['description']))
                                        <p class="gc-research-branch__desc">{{ $branch['description'] }}</p>
                                    @endif
                                </header>
                                <ul class="gc-research-grid">
                                    @foreach ($branch['researches'] as $research)
                                        @include('research.partials.card', ['research' => $research, 'formatDuration' => $formatDuration])
                                    @endforeach
                                </ul>
                            </div>
                        @endforeach
                    </div>
                @else
                <ul class="gc-research-grid">
                    @foreach ($block['researches'] as $research)
                        @include('research.partials.card', ['research' => $research, 'formatDuration' => $formatDuration])
                    @endforeach
                </ul>
                @endif
            </section>
        @empty
            <p class="gc-panel gc-panel-compact text-gc-muted">{{ __('No research projects are configured yet.') }}</p>
        @endforelse
    </div>
</x-commander-layout>
