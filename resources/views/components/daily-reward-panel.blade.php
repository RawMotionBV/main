@props(['panel'])

<section class="gc-panel gc-panel-compact gc-daily-reward" aria-labelledby="daily-reward-heading">
    <div class="flex items-start justify-between gap-2">
        <div>
            <p id="daily-reward-heading" class="gc-section-subtitle mb-0">{{ __('Daily stipend') }}</p>
            <p class="font-mono text-[10px] text-gc-muted mt-1">
                {{ __('Streak') }}: <span class="text-gc-cyan tabular-nums">{{ $panel['streak'] }}</span>
                · {{ __('Track day') }} <span class="tabular-nums">{{ $panel['cycle_day'] }}/7</span>
            </p>
        </div>
        @if ($panel['can_claim'])
            <span class="gc-badge gc-badge--ready">{{ __('Ready') }}</span>
        @else
            <span class="gc-badge gc-badge--cooldown">{{ __('Claimed') }}</span>
        @endif
    </div>

    <div class="mt-3">
        <p class="font-mono text-[10px] uppercase text-gc-muted mb-1.5">{{ __('7-day supply track') }}</p>
        <div class="grid grid-cols-7 gap-1">
            @foreach ($panel['cycle_days'] as $day)
                <div @class([
                    'rounded-md border px-1 py-1.5 text-center min-h-[2.75rem] flex flex-col justify-center',
                    'border-gc-cyan/50 bg-gc-cyan/10' => $day['state'] === 'current' && $panel['can_claim'],
                    'border-gc-green/40 bg-gc-green/10' => $day['state'] === 'claimed_today',
                    'border-gc-border/60 bg-gc-surface/40 opacity-70' => $day['state'] === 'past',
                    'border-gc-border/50 bg-gc-surface/30' => $day['state'] === 'upcoming',
                ])>
                    <span class="font-mono text-[9px] text-gc-muted">{{ $day['day'] }}</span>
                </div>
            @endforeach
        </div>
    </div>

    <div class="mt-3 rounded-lg border border-gc-border/60 bg-gc-surface/40 px-3 py-2.5">
        <p class="font-mono text-[10px] uppercase text-gc-muted">{{ $panel['can_claim'] ? __('Today’s package') : __('Next package') }}</p>
        <p class="font-mono text-sm text-gc-amber tabular-nums mt-1">
            @foreach (['credits' => 'CR', 'iron' => 'Fe', 'crystal' => 'Ct', 'gas' => 'Gs'] as $key => $label)
                @if (! empty($panel['reward_preview'][$key]))
                    +{{ number_format($panel['reward_preview'][$key]) }} {{ $label }}@if (! $loop->last) · @endif
                @endif
            @endforeach
        </p>
    </div>

    <div class="mt-3 rounded-lg border border-gc-border/50 bg-gc-surface/30 px-3 py-2.5">
        <p class="font-mono text-[10px] uppercase text-gc-cyan/80">{{ __('Command briefing') }}</p>
        <p class="font-medium text-xs text-gc-text mt-1">{{ $panel['briefing']['title'] }}</p>
        <p class="font-mono text-[11px] text-gc-muted mt-1 leading-relaxed">{{ $panel['briefing']['body'] }}</p>
    </div>

    <p class="font-mono text-[10px] text-gc-muted mt-2 leading-relaxed">{{ $panel['streak_rule'] }}</p>

    @if ($panel['can_claim'])
        <form method="POST" action="{{ route('daily-rewards.claim') }}" class="mt-3" data-gc-submit-lock>
            @csrf
            <button type="submit" class="gc-btn-primary w-full" data-gc-loading-label="{{ __('Claiming…') }}">
                {{ __('Claim daily stipend') }}
            </button>
        </form>
    @else
        <p class="font-mono text-xs text-gc-muted mt-3 text-center">
            {{ __('Next stipend at 00:00 UTC (:date).', ['date' => $panel['next_claim_at']->format('M j')]) }}
        </p>
    @endif
</section>
