@props(['queue' => [], 'planet' => null])

<section class="gc-research-queue gc-building-queue gc-panel" aria-label="{{ __('Construction queue') }}">
    <header class="gc-research-queue__head">
        <div>
            <p class="gc-label-tactical">{{ __('Infrastructure command') }}</p>
            <h2 class="gc-research-queue__title">{{ __('Construction queue') }}</h2>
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
                    <p class="text-[10px] font-tactical uppercase tracking-wider text-gc-accent">{{ __('Active construction') }}</p>
                    <p class="font-tactical text-base text-gc-text">{{ $queue['active']['title'] }}</p>
                    @if ($queue['active']['slot_label'] ?? null)
                        <p class="text-[11px] text-gc-muted font-mono">{{ $queue['active']['slot_label'] }}</p>
                    @endif
                </div>
                <span class="gc-badge gc-badge--ok">{{ __('Active') }}</span>
            </div>

            <div class="gc-research-queue__progress-track" role="progressbar" aria-valuenow="{{ $queue['active']['progress_percent'] }}">
                <div class="gc-research-queue__progress-fill" style="width: {{ $queue['active']['progress_percent'] }}%"></div>
            </div>

            <div class="flex flex-wrap justify-between gap-2 mt-2 text-xs font-mono">
                <span class="text-gc-cyan gc-data" data-gc-countdown data-remaining="{{ $queue['active']['remaining_seconds'] }}">
                    {{ __('Remaining') }}: <span class="gc-countdown-value">{{ $queue['active']['remaining_label'] }}</span>
                </span>
                <span class="text-gc-muted">{{ $queue['active']['completes_label'] }}</span>
            </div>
        </div>
    @else
        <p class="text-sm text-gc-muted gc-research-queue__idle">{{ __('No active construction — queue a build from an empty slot below.') }}</p>
    @endif

    @if (! empty($queue['queued']))
        <div class="gc-research-queue__waiting mt-4">
            <p class="gc-section-subtitle mb-2">{{ __('Upcoming construction') }}</p>
            <ol class="gc-research-queue__list">
                @foreach ($queue['queued'] as $item)
                    <li class="gc-research-queue__list-item">
                        <div class="min-w-0 flex-1">
                            <span class="gc-data text-gc-muted text-[10px]">#{{ $item['position'] }}</span>
                            <p class="font-tactical text-sm text-gc-text truncate">{{ $item['title'] }}</p>
                            <p class="text-[11px] text-gc-muted mt-0.5">
                                {{ $item['duration_label'] }} · {{ $item['estimated_start_label'] }}
                            </p>
                        </div>
                        @if ($planet)
                            <form method="POST" action="{{ route('planets.buildings.queue.cancel', [$planet, $item['id']]) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-xs text-gc-warning hover:underline shrink-0">{{ __('Remove') }}</button>
                            </form>
                        @endif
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
