@props(['queue' => []])

<section class="gc-research-queue gc-panel" aria-label="{{ __('Research queue') }}">
    <header class="gc-research-queue__head">
        <div>
            <p class="gc-label-tactical">{{ __('R&D command') }}</p>
            <h2 class="gc-research-queue__title">{{ __('Research queue') }}</h2>
        </div>
        @if (($queue['queue_length'] ?? 0) > 0)
            <span class="gc-badge gc-badge--cooldown">
                {{ __(':n waiting', ['n' => $queue['queue_length']]) }}
            </span>
        @endif
    </header>

    @if ($queue['active'] ?? null)
        <div class="gc-research-queue__active">
            <div class="flex flex-wrap justify-between gap-2 items-start mb-2">
                <div>
                    <p class="text-[10px] font-tactical uppercase tracking-wider text-gc-accent">{{ __('Active project') }}</p>
                    <p class="font-tactical text-base text-gc-text">{{ $queue['active']['title'] }}</p>
                </div>
                <span class="gc-badge gc-badge--ok">{{ __('Active') }}</span>
            </div>

            <div class="gc-research-queue__progress-track" role="progressbar" aria-valuenow="{{ $queue['active']['progress_percent'] }}" aria-valuemin="0" aria-valuemax="100">
                <div class="gc-research-queue__progress-fill" style="width: {{ $queue['active']['progress_percent'] }}%"></div>
            </div>

            <div class="flex flex-wrap justify-between gap-2 mt-2 text-xs font-mono">
                <span class="text-gc-cyan gc-data" data-gc-countdown data-remaining="{{ $queue['active']['remaining_seconds'] }}">
                    {{ __('Remaining') }}: <span class="gc-countdown-value">{{ $queue['active']['remaining_label'] }}</span>
                </span>
                <span class="text-gc-muted">{{ $queue['active']['completes_label'] }}</span>
            </div>

            @if ($queue['active']['started_at_label'] ?? null)
                <p class="text-[11px] text-gc-muted mt-1">{{ $queue['active']['started_at_label'] }}</p>
            @endif

            @if (! empty($queue['next_unlock_titles']))
                <p class="text-[11px] text-gc-secondary mt-3 border-t border-gc-border/60 pt-2">
                    <span class="text-gc-muted">{{ __('On completion unlocks') }}:</span>
                    {{ implode(', ', $queue['next_unlock_titles']) }}
                </p>
            @endif

            <form method="POST" action="{{ route('queues.research.cancel', $queue['active']['id']) }}" class="mt-3">
                @csrf
                @method('DELETE')
                <button type="submit" class="gc-btn gc-btn--ghost text-xs text-gc-warning">
                    {{ __('Cancel active (no refund by default)') }}
                </button>
            </form>
        </div>
    @else
        <p class="text-sm text-gc-muted gc-research-queue__idle">{{ __('No active research — start a project from the categories below.') }}</p>
    @endif

    @if (! empty($queue['queued']))
        <div class="gc-research-queue__waiting mt-4">
            <p class="gc-section-subtitle mb-2">{{ __('Upcoming queue') }}</p>
            <ol class="gc-research-queue__list">
                @foreach ($queue['queued'] as $item)
                    <li class="gc-research-queue__list-item">
                        <div class="min-w-0 flex-1">
                            <span class="gc-data text-gc-muted text-[10px]">#{{ $item['position'] }}</span>
                            <p class="font-tactical text-sm text-gc-text truncate">{{ $item['title'] }}</p>
                            <p class="text-[11px] text-gc-muted mt-0.5">
                                {{ $item['duration_label'] }}
                                · {{ $item['estimated_start_label'] }}
                            </p>
                        </div>
                        <form method="POST" action="{{ route('queues.research.cancel', $item['id']) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs text-gc-warning hover:underline shrink-0">{{ __('Remove') }}</button>
                        </form>
                    </li>
                @endforeach
            </ol>
        </div>
    @endif
</section>

@once
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('[data-gc-countdown]').forEach((el) => {
                if (el.dataset.gcCountdownInit) return;
                el.dataset.gcCountdownInit = '1';
                let remaining = parseInt(el.dataset.remaining || '0', 10);
                const valueEl = el.querySelector('.gc-countdown-value');
                if (! valueEl || Number.isNaN(remaining)) return;

                const tick = () => {
                    if (remaining <= 0) {
                        valueEl.textContent = @json(__('Complete'));
                        return;
                    }
                    const h = Math.floor(remaining / 3600);
                    const m = Math.floor((remaining % 3600) / 60);
                    const s = remaining % 60;
                    valueEl.textContent = h > 0
                        ? `${h}h ${m}m`
                        : (m > 0 ? `${m} min ${s}s` : `${s} s`);
                    remaining -= 1;
                };

                tick();
                window.setInterval(tick, 1000);
            });
        });
    </script>
@endonce
