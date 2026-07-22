@props(['research', 'formatDuration'])

<li @class([
    'gc-research-card',
    'gc-research-card--'.$research['status'],
])>
    <div class="gc-research-card__top">
        <div class="gc-research-card__title-wrap">
            @if (! empty($research['tier_label']))
                <p class="gc-research-card__tier">{{ $research['tier_label'] }}</p>
            @endif
            <h3 class="gc-research-card__name">{{ $research['title'] }}</h3>
        </div>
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

    @if ($research['unlock_buildings'] !== [])
        <p class="gc-research-card__reqs mt-2">
            <span class="text-gc-muted">{{ __('Unlocks buildings') }}:</span>
            @foreach ($research['unlock_buildings'] as $building)
                <span class="gc-research-req gc-research-req--reward">{{ $building['name'] }}</span>@if (! $loop->last)<span class="text-gc-muted"> · </span>@endif
            @endforeach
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
