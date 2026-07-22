@php
    $formatCosts = function (array $costs): string {
        $parts = [];
        foreach (['credits', 'iron', 'crystal', 'gas'] as $field) {
            if (! empty($costs[$field])) {
                $parts[] = ucfirst($field).': '.$costs[$field];
            }
        }

        return $parts === [] ? '—' : implode(' · ', $parts);
    };
@endphp

<x-commander-layout>
    <x-slot name="header">
        <header class="sticky top-0 z-10 border-b border-gc-border bg-gc-bg lg:static gc-bridge-header">
            <div class="gc-page-wrap py-4">
                <p class="font-mono text-[10px] uppercase tracking-[0.35em] text-gc-muted mb-1">{{ __('Research lab') }}</p>
                <h1 class="text-xl font-semibold text-gc-text">{{ __('Research queue') }}</h1>
            </div>
        </header>
    </x-slot>

    <div class="gc-page-wrap gc-desktop-subpage space-y-4">
        @if (session('status'))
            <p class="gc-panel gc-panel-compact text-sm text-gc-success">{{ session('status') }}</p>
        @endif

        @include('queues.partials.panel', ['panel' => $panel, 'cancelRoute' => 'queues.research.cancel'])

        <section class="gc-panel gc-panel-compact">
            <p class="gc-section-subtitle">{{ __('Available research') }}</p>
            @if ($playerResource)
                <p class="text-xs text-gc-muted mb-3 font-mono">
                    {{ __('Credits :c · Iron :i · Crystal :cr · Gas :g', [
                        'c' => $playerResource->credits,
                        'i' => $playerResource->iron,
                        'cr' => $playerResource->crystal,
                        'g' => $playerResource->gas,
                    ]) }}
                </p>
            @endif
            <ul class="space-y-3">
                @foreach ($options as $option)
                    <li class="border border-gc-border rounded-lg p-3">
                        <div class="flex flex-wrap justify-between gap-2">
                            <div>
                                <p class="font-tactical text-sm text-gc-accent">{{ $option['title'] }}</p>
                                <p class="text-xs text-gc-muted mt-1">{{ $option['description'] }}</p>
                                <p class="font-mono text-[11px] text-gc-secondary mt-2">
                                    {{ $formatCosts($option['costs']) }}
                                    · {{ __('~:sec s', ['sec' => $option['build_seconds']]) }}
                                </p>
                            </div>
                            <form method="POST" action="{{ route('queues.research.store') }}">
                                @csrf
                                <input type="hidden" name="research_definition_id" value="{{ $option['id'] }}">
                                <button type="submit" class="gc-btn gc-btn--primary text-xs" @disabled(! $option['can_enqueue'])>
                                    {{ __('Enqueue') }}
                                </button>
                            </form>
                        </div>
                        @if ($option['blocked_reason'])
                            <p class="text-[11px] text-gc-warning mt-2">{{ $option['blocked_reason'] }}</p>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>
    </div>
</x-commander-layout>
