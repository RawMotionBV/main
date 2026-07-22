<x-admin-layout>
    <x-slot name="header">
        @include('admin.partials.page-header', ['title' => $alliance->name])
    </x-slot>

    @if (session('status'))
        <div class="gc-panel gc-panel-body mb-6 border-l-2 border-gc-accent"><p class="text-sm text-gc-accent">{{ session('status') }}</p></div>
    @endif

    <div class="grid gap-6 xl:grid-cols-2">
        <section class="gc-panel gc-panel-body space-y-3 text-sm">
            <p><span class="text-gc-muted">{{ __('Round') }}:</span> {{ $alliance->gameRound?->name }}</p>
            <p><span class="text-gc-muted">{{ __('Planet (sector)') }}:</span> {{ $alliance->sector?->name }}</p>
            <p><span class="text-gc-muted">{{ __('Founder') }}:</span> {{ $alliance->founder?->name }}</p>
            <p><span class="text-gc-muted">{{ __('Members') }}:</span> {{ $alliance->member_count }}/{{ $alliance->max_members }}</p>

            @can(\App\Support\AdminPermission::ALLIANCES_MANAGE)
                @if ($activation && ! $activation->isSettled())
                    <form method="POST" action="{{ route('admin.alliances.activations.mark-paid', $activation) }}" class="space-y-2 pt-4 border-t border-gc-border">
                        @csrf
                        <p class="gc-label-tactical">{{ __('Mark activation paid / waived') }}</p>
                        <input type="text" name="payment_reference" placeholder="{{ __('Payment reference') }}" class="gc-input w-full">
                        <select name="status" class="gc-input w-full">
                            <option value="paid">{{ __('Paid') }}</option>
                            <option value="waived">{{ __('Waived (dev)') }}</option>
                        </select>
                        <button type="submit" class="gc-btn gc-btn-primary text-sm">{{ __('Confirm activation') }}</button>
                    </form>
                @endif
            @endcan
        </section>

        <section class="gc-panel gc-panel-body">
            <h2 class="gc-section-title">{{ __('Member round points') }}</h2>
            <ul class="mt-3 text-sm space-y-2">
                @foreach ($alliance->activeMembers as $member)
                    <li class="flex justify-between gap-2 items-center">
                        <span>{{ $member->user?->name }}</span>
                        <span class="font-mono">{{ $memberScores[$member->user_id] ?? 0 }}</span>
                    </li>
                    @can(\App\Support\AdminPermission::ALLIANCES_MANAGE)
                        <li class="pb-2 border-b border-gc-border">
                            <form method="POST" action="{{ route('admin.alliances.players.adjust-points', $member->user) }}" class="flex gap-2 items-center">
                                @csrf
                                <input type="hidden" name="game_round_id" value="{{ $alliance->game_round_id }}">
                                <input type="number" name="points" min="0" value="{{ $memberScores[$member->user_id] ?? 0 }}" class="gc-input w-24 text-xs">
                                <button type="submit" class="gc-btn gc-btn-secondary text-xs">{{ __('Set') }}</button>
                            </form>
                        </li>
                    @endcan
                @endforeach
            </ul>
        </section>
    </div>
</x-admin-layout>
