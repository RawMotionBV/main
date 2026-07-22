<section class="gc-panel gc-panel-compact">
    <p class="gc-section-subtitle">{{ __('Queue status') }}</p>

    @if ($panel['active'])
        <div class="mb-3">
            <x-queue-timer-card :item="$panel['active']" />
            <form method="POST" action="{{ route($cancelRoute, $panel['active']) }}" class="mt-2">
                @csrf
                @method('DELETE')
                <button type="submit" class="gc-btn gc-btn--ghost text-xs">{{ __('Cancel active') }}</button>
            </form>
        </div>
    @else
        <p class="text-xs text-gc-muted">{{ __('No active project — enqueue below.') }}</p>
    @endif

    @if ($panel['queued']->isNotEmpty())
        <p class="gc-label-tactical mt-4 mb-2">{{ __('Waiting') }}</p>
        <ul class="space-y-2">
            @foreach ($panel['queued'] as $queued)
                <li class="flex justify-between items-center gap-2 border border-gc-border rounded p-2 text-xs">
                    <span>{{ $queued->meta['title'] ?? $queued->subject_key }}</span>
                    <form method="POST" action="{{ route($cancelRoute, $queued) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-gc-warning hover:underline">{{ __('Cancel') }}</button>
                    </form>
                </li>
            @endforeach
        </ul>
    @endif
</section>
