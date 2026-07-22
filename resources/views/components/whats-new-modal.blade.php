@props(['highlight'])

@if ($highlight)
    <div
        class="fixed inset-0 z-[60] flex items-end sm:items-center justify-center p-4 sm:p-6"
        role="dialog"
        aria-modal="true"
        aria-labelledby="whats-new-title"
        x-data="{ open: true }"
        x-show="open"
        x-cloak
    >
        <div
            class="absolute inset-0 bg-gc-bg/85 backdrop-blur-sm"
            x-show="open"
            x-transition.opacity
            @click="open = false"
            aria-hidden="true"
        ></div>

        <div
            class="relative w-full max-w-lg gc-panel gc-panel-body shadow-2xl border-gc-cyan/30 max-h-[min(90vh,32rem)] overflow-y-auto"
            x-show="open"
            x-transition
            @click.stop
        >
            <p class="font-mono text-[10px] uppercase tracking-widest text-gc-cyan/90">
                {{ __('What\'s new') }}
                @if (! empty($highlight['published_label']))
                    <span class="text-gc-muted">· {{ $highlight['published_label'] }}</span>
                @endif
            </p>
            <h2 id="whats-new-title" class="font-semibold text-base text-gc-text mt-1">{{ $highlight['title'] }}</h2>

            @if (! empty($highlight['summary']))
                <p class="font-mono text-xs text-gc-muted mt-2 leading-relaxed">{{ $highlight['summary'] }}</p>
            @endif

            @if (! empty($highlight['bullets']))
                <ul class="mt-4 space-y-2.5">
                    @foreach ($highlight['bullets'] as $bullet)
                        <li class="rounded-lg border border-gc-border/60 bg-gc-surface/40 px-3 py-2">
                            <p class="font-mono text-[9px] uppercase text-gc-cyan/80">{{ $bullet['type'] }}</p>
                            <p class="font-medium text-sm text-gc-text mt-0.5">{{ $bullet['title'] }}</p>
                            @if (! empty($bullet['body']))
                                <p class="font-mono text-[11px] text-gc-muted mt-1 leading-relaxed">{{ $bullet['body'] }}</p>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif

            <div class="mt-5 flex flex-col-reverse sm:flex-row gap-2 sm:gap-3">
                <form method="POST" action="{{ route('whats-new.dismiss') }}" class="flex-1">
                    @csrf
                    <input type="hidden" name="changelog_release_id" value="{{ $highlight['release_id'] }}">
                    <button type="submit" class="gc-btn-primary w-full">
                        {{ __('Got it') }}
                    </button>
                </form>
                <a href="{{ $highlight['detail_url'] }}" class="gc-btn-action w-full text-center flex-1">
                    {{ __('Read full patch notes') }}
                </a>
            </div>
        </div>
    </div>
@endif
