@props(['action'])

<li {{ $attributes->merge(['class' => 'gc-card']) }}>
    <div class="flex items-start justify-between gap-2">
        <span class="text-gc-text text-sm font-medium">{{ $action['title'] }}</span>
        <span @class([
            'gc-badge',
            'gc-badge--ready' => $action['can_execute'],
            'gc-badge--cooldown' => ! $action['can_execute'] && $action['available_at'],
            'gc-badge--blocked' => ! $action['can_execute'] && ! $action['available_at'],
        ])>
            @if ($action['can_execute'])
                {{ __('Ready') }}
            @elseif ($action['available_at'])
                {{ __('Cooldown') }}
            @else
                {{ __('Blocked') }}
            @endif
        </span>
    </div>
    <p class="text-gc-muted text-xs leading-relaxed">{{ $action['detail'] }}</p>
    <p class="font-mono text-[10px] text-gc-muted">
        {{ __('Cooldown after use: :min min', ['min' => $action['cooldown_minutes']]) }}
    </p>

    @if ($action['blocked_reason'] && ! $action['can_execute'])
        <p class="font-mono text-[10px] text-amber-400/90 leading-relaxed">{{ $action['blocked_reason'] }}</p>
    @endif

    @if ($action['can_execute'])
        <form method="POST" action="{{ route('mining.execute', $action['key']) }}" class="pt-1" data-gc-submit-lock>
            @csrf
            <button type="submit" class="gc-btn-primary w-full" data-gc-loading-label="{{ __('Extracting…') }}">
                {{ __('Execute extraction') }}
            </button>
        </form>
    @endif
</li>
