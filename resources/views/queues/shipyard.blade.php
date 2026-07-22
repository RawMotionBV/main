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
                <p class="font-mono text-[10px] uppercase tracking-[0.35em] text-gc-muted mb-1">{{ __('Orbital shipyard') }}</p>
                <h1 class="text-xl font-semibold text-gc-text">{{ __('Shipyard queue') }}</h1>
            </div>
        </header>
    </x-slot>

    <div class="gc-page-wrap gc-desktop-subpage space-y-4">
        @if (session('status'))
            <p class="gc-panel gc-panel-compact text-sm text-gc-success">{{ session('status') }}</p>
        @endif

        @include('queues.partials.panel', ['panel' => $panel, 'cancelRoute' => 'queues.shipyard.cancel'])

        <section class="gc-panel gc-panel-compact">
            <p class="gc-section-subtitle">{{ __('Hull blueprints') }}</p>
            <ul class="space-y-3">
                @foreach ($options as $option)
                    <li class="border border-gc-border rounded-lg p-3">
                        <div class="flex flex-wrap justify-between gap-2 items-end">
                            <div>
                                <p class="font-tactical text-sm text-gc-accent">{{ $option['name'] }}</p>
                                <p class="text-xs text-gc-muted">{{ $option['ship_class'] }}</p>
                                <p class="font-mono text-[11px] text-gc-secondary mt-2">
                                    {{ $formatCosts($option['costs']) }} {{ __('per hull') }}
                                    · {{ __('~:sec s each', ['sec' => $option['build_seconds']]) }}
                                </p>
                            </div>
                            <form method="POST" action="{{ route('queues.shipyard.store') }}" class="flex items-end gap-2">
                                @csrf
                                <input type="hidden" name="ship_definition_id" value="{{ $option['id'] }}">
                                <label class="text-xs text-gc-muted">
                                    {{ __('Qty') }}
                                    <input type="number" name="quantity" value="1" min="1" max="99" class="gc-input w-16 ml-1">
                                </label>
                                <button type="submit" class="gc-btn gc-btn--primary text-xs" @disabled(! $option['can_enqueue'])>
                                    {{ __('Build') }}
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
