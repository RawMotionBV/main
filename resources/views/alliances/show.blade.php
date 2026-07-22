<x-commander-layout>
    <x-slot name="header">
        <header class="sticky top-0 z-10 border-b border-gc-border bg-gc-bg lg:static gc-bridge-header">
            <div class="gc-page-wrap py-4">
                <p class="font-mono text-[10px] uppercase tracking-[0.35em] text-gc-muted mb-1">{{ __('Alliance') }}</p>
                <h1 class="text-xl font-semibold text-gc-text">[{{ $alliance->tag }}] {{ $alliance->name }}</h1>
                <p class="text-xs text-gc-muted mt-1">{{ $alliance->sector?->name }} · {{ $alliancePoints }} {{ __('points') }}</p>
            </div>
        </header>
    </x-slot>

    <div class="gc-page-wrap gc-desktop-subpage space-y-6">
        @if ($alliance->description)
            <section class="gc-panel gc-panel-compact text-sm text-gc-secondary">{{ $alliance->description }}</section>
        @endif

        @if (! $alliance->isActivated())
            <section class="gc-panel gc-panel-body border-l-2 border-gc-warning">
                <p class="text-sm">{{ __('Round activation (9.99 EUR) required before others can join.') }}</p>
                @if ($alliance->founder_user_id === auth()->id())
                    <form method="POST" action="{{ route('alliances.request-activation', $alliance) }}" class="mt-3">
                        @csrf
                        <button type="submit" class="gc-btn gc-btn-secondary text-sm">{{ __('Request payment / dev activation') }}</button>
                    </form>
                @endif
            </section>
        @endif

        <section class="gc-panel gc-panel-body">
            <h2 class="gc-section-title">{{ __('Members') }} ({{ $alliance->member_count }}/{{ $alliance->max_members }})</h2>
            <ul class="mt-3 space-y-2 text-sm">
                @foreach ($alliance->activeMembers as $member)
                    <li>{{ $member->user?->name }} · <span class="text-gc-muted">{{ $member->role->label() }}</span></li>
                @endforeach
            </ul>

            @if ($membership?->alliance_id === $alliance->id)
                <form method="POST" action="{{ route('alliances.leave', $alliance) }}" class="mt-4" onsubmit="return confirm('{{ __('Leave this alliance?') }}')">
                    @csrf
                    <button type="submit" class="gc-btn gc-btn-secondary text-sm">{{ __('Leave alliance') }}</button>
                </form>
            @elseif ($alliance->isActivated() && ! $membership)
                <form method="POST" action="{{ route('alliances.join', $alliance) }}" class="mt-4">
                    @csrf
                    <button type="submit" class="gc-btn gc-btn-primary text-sm">{{ __('Join alliance') }}</button>
                </form>
            @endif
        </section>

        @if ($membership?->alliance_id === $alliance->id && $alliance->activeMembers->count() > 1)
            <section class="gc-panel gc-panel-body">
                <h2 class="gc-section-title">{{ __('Send support troops') }}</h2>
                <form method="POST" action="{{ route('alliances.support', $alliance) }}" class="space-y-3 mt-3">
                    @csrf
                    <label class="block space-y-1">
                        <span class="gc-label-tactical">{{ __('Recipient') }}</span>
                        <select name="to_user_id" class="gc-input w-full" required>
                            @foreach ($alliance->activeMembers as $member)
                                @if ($member->user_id !== auth()->id())
                                    <option value="{{ $member->user_id }}">{{ $member->user?->name }}</option>
                                @endif
                            @endforeach
                        </select>
                    </label>
                    <label class="block space-y-1">
                        <span class="gc-label-tactical">{{ __('Quantity') }}</span>
                        <input type="number" name="quantity" min="1" value="10" class="gc-input w-full" required>
                    </label>
                    <label class="block space-y-1">
                        <span class="gc-label-tactical">{{ __('Notes') }}</span>
                        <input type="text" name="notes" class="gc-input w-full" maxlength="500">
                    </label>
                    <button type="submit" class="gc-btn gc-btn-primary text-sm">{{ __('Send support') }}</button>
                </form>
            </section>
        @endif

        @if ($supportTroops->isNotEmpty())
            <section class="gc-panel gc-panel-body">
                <h2 class="gc-section-title">{{ __('Recent support') }}</h2>
                <ul class="mt-2 text-xs text-gc-muted space-y-1">
                    @foreach ($supportTroops as $row)
                        <li>{{ $row->fromUser?->name }} → {{ $row->toUser?->name }}: {{ $row->troop_count }} ({{ $row->status->value }})</li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
</x-commander-layout>
