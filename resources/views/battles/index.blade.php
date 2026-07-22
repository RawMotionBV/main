<x-commander-layout>
    <x-slot name="header">
        <x-commander-page-header
            :title="__('Battle history')"
            :subtitle="__('Recent combat reports')"
        />
    </x-slot>

    <div class="gc-page-wrap space-y-6">
        <nav class="flex flex-wrap gap-2 text-sm" aria-label="{{ __('Filter battles') }}">
            @php
                $filters = [
                    '' => __('All'),
                    'attacks' => __('Attacks'),
                    'defenses' => __('Defenses'),
                    'supports' => __('Support'),
                ];
            @endphp
            @foreach ($filters as $key => $label)
                <a
                    href="{{ route('battles.index', $key !== '' ? ['role' => $key] : []) }}"
                    @class([
                        'px-3 py-1 rounded border text-xs uppercase tracking-wide',
                        'border-gc-accent text-gc-accent' => ($filter ?: '') === $key,
                        'border-gc-border text-gc-muted hover:text-gc-secondary' => ($filter ?: '') !== $key,
                    ])
                >{{ $label }}</a>
            @endforeach
        </nav>

        <section class="gc-panel gc-panel-body">
            @if ($battles->isEmpty())
                <p class="text-sm text-gc-muted">{{ __('No battle reports yet.') }}</p>
            @else
                <ul class="divide-y divide-gc-border">
                    @foreach ($battles as $battle)
                        @php
                            $myRole = $battle->participants->first()?->role?->value ?? '';
                            $log = $battle->battleLog;
                        @endphp
                        <li class="py-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                            <div>
                                <p class="font-tactical text-gc-accent">
                                    {{ __('Battle #:id', ['id' => $battle->id]) }}
                                    <span class="text-gc-muted font-sans text-xs ml-2">{{ $battle->resolved_at?->format('Y-m-d H:i') }}</span>
                                </p>
                                <p class="text-xs text-gc-muted mt-1">
                                    {{ ucfirst(str_replace('_', ' ', $myRole)) }}
                                    @if ($log)
                                        · {{ ucfirst($log->winner_side->value) }}
                                    @endif
                                </p>
                            </div>
                            <a href="{{ route('battles.show', $battle) }}" class="gc-admin-btn text-center sm:w-auto w-full">
                                {{ __('View report') }}
                            </a>
                        </li>
                    @endforeach
                </ul>

                <div class="mt-6">{{ $battles->links() }}</div>
            @endif
        </section>
    </div>
</x-commander-layout>
