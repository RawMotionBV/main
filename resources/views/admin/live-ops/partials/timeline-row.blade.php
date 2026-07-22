<div class="gc-panel-body flex flex-wrap items-center gap-3 py-3 px-4 text-sm">
    <div class="shrink-0 w-36 text-gc-muted">
        {{ $item->start_at->format('M j, H:i') }}
        @if ($item->end_at)
            <span class="block text-xs">→ {{ $item->end_at->format('M j, H:i') }}</span>
        @endif
    </div>
    <div class="flex-1 min-w-0">
        <a href="{{ route('admin.live-ops.show', $item) }}" class="font-medium text-gc-accent hover:underline">{{ $item->title }}</a>
        <p class="text-xs text-gc-muted mt-0.5">
            {{ $item->type->label() }}
            · {{ $item->status->label() }}
            @if ($item->is_internal)
                · <span class="text-amber-400">{{ __('Internal') }}</span>
            @endif
            @if ($item->gameRound)
                · {{ $item->gameRound->name }}
            @endif
        </p>
    </div>
    @can(\App\Support\AdminPermission::LIVEOPS_MANAGE)
        <a href="{{ route('admin.live-ops.edit', $item) }}" class="text-gc-accent text-xs">{{ __('Edit') }}</a>
    @endcan
</div>
