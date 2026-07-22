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

                <ul class="gc-research-grid">
                    @foreach ($block['researches'] as $research)
                        <li @class([
                            'gc-research-card',
                            'gc-research-card--'.$research['status'],
                        ])>
                            <div class="gc-research-card__top">
                                <h3 class="gc-research-card__name">{{ $research['title'] }}</h3>
                                <span @class([
                                    'gc-research-card__status',
                                    'gc-research-card__status--'.$research['status'],
                                ])>{{ $research['status_label'] }}</span>
                            </div>

                            @if ($research['description'])
                                <p class="gc-research-card__body">{{ $research['description'] }}</p>
                            @endif

                            <dl class="gc-research-card__meta">
                                <div>
                                    <dt>{{ __('Time') }}</dt>
                                    <dd class="gc-data">{{ $formatDuration($research['build_seconds']) }}</dd>
                                </div>
                                <div class="gc-research-card__costs">
                                    <dt>{{ __('Cost') }}</dt>
                                    <dd>
                                        @if ($research['cost_labels'] === [])
                                            <span class="text-gc-muted">—</span>
                                        @else
                                            <ul class="gc-research-cost-list">
                                                @foreach ($research['cost_labels'] as $cost)
                                                    <li>
                                                        <span class="gc-research-cost-list__label">{{ $cost['label'] }}</span>
                                                        <span class="gc-data">{{ number_format($cost['amount']) }}</span>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        @endif
                                    </dd>
                                </div>
                            </dl>

                            @if ($research['prerequisites'] !== [])
                                <p class="gc-research-card__reqs">
                                    <span class="text-gc-muted">{{ __('Requires') }}:</span>
                                    @foreach ($research['prerequisites'] as $req)
                                        <span @class([
                                            'gc-research-req',
                                            'gc-research-req--done' => $req['completed'],
                                        ])>{{ $req['title'] }}</span>@if (! $loop->last)<span class="text-gc-muted"> · </span>@endif
                                    @endforeach
                                </p>
                            @endif

                            @if ($research['status'] === 'locked' && $research['missing_prerequisites'] !== [])
                                <p class="gc-research-card__hint text-gc-warning text-xs mt-2">
                                    {{ __('Complete :list first.', ['list' => collect($research['missing_prerequisites'])->pluck('title')->join(', ')]) }}
                                </p>
                            @endif

                            @if ($research['can_start'])
                                <form method="POST" action="{{ route('queues.research.store') }}" class="gc-research-card__action">
                                    @csrf
                                    <input type="hidden" name="research_definition_id" value="{{ $research['id'] }}">
                                    <button type="submit" class="gc-btn gc-btn--primary text-xs w-full sm:w-auto">
                                        {{ $research['queue_action_label'] }}
                                    </button>
                                </form>
                            @elseif ($research['status'] === 'queued')
                                <p class="gc-research-card__hint text-gc-warning text-xs mt-2">{{ __('Waiting in your research queue.') }}</p>
                            @elseif ($research['status'] === 'completed')
                                <p class="gc-research-card__hint text-gc-success text-xs mt-2">{{ __('Integrated this season.') }}</p>
                            @elseif ($research['status'] === 'in_progress')
                                <p class="gc-research-card__hint text-gc-accent text-xs mt-2">{{ __('See research queue above.') }}</p>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>
        @empty
            <p class="gc-panel gc-panel-compact text-gc-muted">{{ __('No research projects are configured yet.') }}</p>
        @endforelse
    </div>
</x-commander-layout>
