@props(['briefing'])

<section class="gc-panel gc-panel-compact gc-panel--intel" aria-labelledby="world-briefings-heading">
    <h2 id="world-briefings-heading" class="gc-section-title">{{ __('Galactic briefings') }}</h2>
    <p class="font-mono text-[10px] text-gc-muted mb-3 leading-relaxed">
        {{ __('Occasional updates from command intelligence. Some briefings affect mining or missions until they expire.') }}
    </p>

    @if ($briefing['active']->isEmpty() && $briefing['recent']->isEmpty())
        <x-empty-state
            :title="__('All quiet on the frontier')"
            :body="__('No active briefings. The tick will deliver new intel when operations warrant it.')"
            icon="📡"
        />
    @endif

    @if ($briefing['active']->isNotEmpty())
        <ul class="space-y-3 mb-4">
            @foreach ($briefing['active'] as $item)
                <li class="gc-tactical-card gc-tactical-card--intel">
                    <div class="flex items-start justify-between gap-2">
                        <p class="font-medium text-sm text-gc-text">{{ $item->title }}</p>
                        <span @class([
                            'gc-badge',
                            'gc-badge--cooldown' => $item->isAwaitingChoice(),
                            'gc-badge--ready' => ! $item->isAwaitingChoice(),
                        ])>
                            {{ $item->isAwaitingChoice() ? __('Decision') : ucfirst($item->event_type->value) }}
                        </span>
                    </div>
                    <p class="font-mono text-xs text-gc-muted mt-1 leading-relaxed">{{ $item->description }}</p>
                    @if ($item->expires_at)
                        <p class="font-mono text-[10px] text-gc-muted mt-1">
                            {{ __('Expires :time UTC', ['time' => $item->expires_at->format('M j H:i')]) }}
                        </p>
                    @endif
                    @php
                        $effect = $item->effect ?? [];
                    @endphp
                    @if (! empty($effect['mining_percent']))
                        <p class="font-mono text-[10px] text-amber-400/90 mt-1">
                            {{ __('Mining yield :sign:percent% while active', [
                                'sign' => $effect['mining_percent'] > 0 ? '+' : '',
                                'percent' => $effect['mining_percent'],
                            ]) }}
                        </p>
                    @endif
                    @if (! empty($effect['mission_success_delta']))
                        <p class="font-mono text-[10px] text-amber-400/90 mt-1">
                            {{ __('Mission success :sign:percent% while active', [
                                'sign' => $effect['mission_success_delta'] > 0 ? '+' : '',
                                'percent' => $effect['mission_success_delta'],
                            ]) }}
                        </p>
                    @endif

                    @if ($item->isAwaitingChoice())
                        <div class="space-y-2 mt-3">
                            @foreach ($item->worldEvent?->choices ?? [] as $choice)
                                <form method="POST" action="{{ route('briefings.choose', $item) }}" data-gc-submit-lock>
                                    @csrf
                                    <input type="hidden" name="choice" value="{{ $choice['key'] }}">
                                    <button type="submit" class="gc-btn-primary w-full text-left">
                                        <span class="font-medium">{{ $choice['label'] }}</span>
                                        @if (! empty($choice['detail']))
                                            <span class="block text-xs text-gc-muted font-normal mt-0.5">{{ $choice['detail'] }}</span>
                                        @endif
                                    </button>
                                </form>
                            @endforeach
                        </div>
                    @elseif ($item->status->value === 'active')
                        <form method="POST" action="{{ route('briefings.read', $item) }}" class="mt-3">
                            @csrf
                            <button type="submit" class="gc-btn-action w-full text-center">{{ __('Acknowledge briefing') }}</button>
                        </form>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif

    @if ($briefing['recent']->isNotEmpty())
        <p class="gc-section-subtitle">{{ __('Recent archive') }}</p>
        <ul class="space-y-2">
            @foreach ($briefing['recent'] as $item)
                <li class="gc-log-archive">
                    <span class="text-gc-text">{{ $item->title }}</span>
                    · {{ ucfirst($item->status->value) }}
                    @if ($item->choice_key)
                        · {{ $item->choice_key }}
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
</section>
