@props(['panel'])

@if ($panel['active'] ?? false)
    <section class="gc-onboarding-panel" aria-labelledby="onboarding-heading">
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0 flex-1">
                <p id="onboarding-heading" class="font-mono text-[10px] uppercase tracking-widest text-gc-cyan/90">
                    {{ __('Training brief') }}
                    <span class="text-gc-muted tabular-nums">
                        · {{ $panel['position'] }}/{{ $panel['total'] }}
                    </span>
                </p>
                <h2 class="font-semibold text-sm text-gc-text mt-1">{{ $panel['title'] }}</h2>
                <p class="font-mono text-xs text-gc-muted mt-1.5 leading-relaxed">{{ $panel['body'] }}</p>
                @if ($panel['hint'])
                    <p class="font-mono text-[10px] text-amber-400/90 mt-2 leading-relaxed">{{ $panel['hint'] }}</p>
                @endif
            </div>
            <form method="POST" action="{{ route('onboarding.skip') }}" class="shrink-0">
                @csrf
                <button type="submit" class="font-mono text-[10px] uppercase text-gc-muted hover:text-gc-text px-2 py-1">
                    {{ __('Skip') }}
                </button>
            </form>
        </div>

        <div class="flex flex-wrap gap-1.5 mt-3" aria-hidden="true">
            @for ($i = 1; $i <= $panel['total']; $i++)
                <span @class([
                    'h-1 flex-1 min-w-[1.5rem] rounded-full',
                    'bg-gc-cyan/80' => $i <= $panel['position'],
                    'bg-gc-border/80' => $i > $panel['position'],
                ])></span>
            @endfor
        </div>

        @if ($panel['mode'] === 'acknowledge')
            @if ($panel['target_id'])
                <a href="#{{ $panel['target_id'] }}" class="gc-btn-action w-full text-center mt-3 block">
                    {{ __('Show me') }}
                </a>
            @endif
            <form method="POST" action="{{ route('onboarding.acknowledge') }}" class="mt-2">
                @csrf
                <input type="hidden" name="step" value="{{ $panel['step_key'] }}">
                <button type="submit" class="gc-btn-primary w-full">
                    {{ __('Continue') }}
                </button>
            </form>
        @elseif ($panel['mode'] === 'action' && $panel['target_id'])
            <a href="#{{ $panel['target_id'] }}" class="gc-btn-action w-full text-center mt-3 block">
                {{ __('Jump to objective') }}
            </a>
        @endif
    </section>
@endif
