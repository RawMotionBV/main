<x-admin-layout>
    <x-slot name="header">
        @include('admin.partials.page-header', [
            'title' => $item->title,
            'action' => auth()->user()->can(\App\Support\AdminPermission::LIVEOPS_MANAGE)
                ? '<a href="'.route('admin.live-ops.edit', $item).'" class="gc-admin-btn gc-admin-btn--primary">'.__('Edit').'</a>'
                : null,
        ])
    </x-slot>

    <div class="gc-panel gc-panel-body max-w-2xl space-y-4 text-sm">
        <p><span class="gc-label-tactical">{{ __('Type') }}</span> {{ $item->type->label() }}</p>
        <p><span class="gc-label-tactical">{{ __('Status') }}</span> {{ $item->status->label() }}</p>
        <p><span class="gc-label-tactical">{{ __('Schedule') }}</span> {{ $item->start_at->format('Y-m-d H:i') }}
            @if ($item->end_at) → {{ $item->end_at->format('Y-m-d H:i') }} @endif
        </p>
        @if ($item->is_internal)
            <p class="text-amber-400">{{ __('Staff-only item — not shown to players.') }}</p>
        @endif
        @if ($item->description)
            <div>
                <p class="gc-label-tactical mb-1">{{ __('Description') }}</p>
                <p class="whitespace-pre-wrap">{{ $item->description }}</p>
            </div>
        @endif
        @if ($item->internal_notes)
            <div>
                <p class="gc-label-tactical mb-1">{{ __('Internal notes') }}</p>
                <p class="whitespace-pre-wrap text-gc-muted">{{ $item->internal_notes }}</p>
            </div>
        @endif
        <ul class="text-gc-muted space-y-1">
            @if ($item->gameRound)
                <li>{{ __('Game round') }}: {{ $item->gameRound->name }}</li>
            @endif
            @if ($item->changelogRelease)
                <li>{{ __('Changelog') }}: {{ $item->changelogRelease->title }}</li>
            @endif
            @if ($item->messageCampaign)
                <li>{{ __('Campaign') }}: {{ $item->messageCampaign->title }}</li>
            @endif
            @if ($item->worldEvent)
                <li>{{ __('World event') }}: {{ $item->worldEvent->title }}</li>
            @endif
            @if ($item->createdBy)
                <li>{{ __('Created by') }}: {{ $item->createdBy->name }}</li>
            @endif
        </ul>
        <a href="{{ route('admin.live-ops.index') }}" class="inline-block text-gc-accent">{{ __('← Back to calendar') }}</a>
    </div>
</x-admin-layout>
