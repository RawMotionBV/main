<x-admin-layout>
    <x-slot name="header">
        @include('admin.partials.page-header', [
            'title' => __('Live-ops calendar'),
            'action' => auth()->user()->can(\App\Support\AdminPermission::LIVEOPS_MANAGE)
                ? '<a href="'.route('admin.live-ops.create').'" class="gc-admin-btn gc-admin-btn--primary">'.__('New item').'</a>'
                : null,
        ])
    </x-slot>

    @if (session('status'))
        <p class="mb-4 text-sm text-gc-accent">{{ session('status') }}</p>
    @endif

    @if ($activeRound)
        <div class="gc-panel gc-panel-body mb-6 border-l-4 border-gc-accent">
            <p class="gc-label-tactical">{{ __('Active game round') }}</p>
            <p class="font-tactical text-lg text-gc-text mt-1">{{ $activeRound->name }} <span class="text-gc-muted text-sm">#{{ $activeRound->sequence }}</span></p>
            <p class="text-sm text-gc-muted mt-1">
                {{ $activeRound->start_at?->format('Y-m-d H:i') }}
                @if ($activeRound->end_at)
                    → {{ $activeRound->end_at->format('Y-m-d H:i') }}
                @endif
            </p>
            @if ($suggestRoundEndItem && auth()->user()->can(\App\Support\AdminPermission::LIVEOPS_MANAGE))
                <p class="text-sm mt-3 text-amber-400/90">
                    {{ __('No round-end calendar item is linked to this season yet.') }}
                    <a href="{{ route('admin.live-ops.create', ['type' => 'round_end', 'game_round_id' => $activeRound->id, 'start_at' => $activeRound->end_at?->format('Y-m-d\TH:i')]) }}" class="underline text-gc-accent">{{ __('Create round end item') }}</a>
                </p>
            @endif
        </div>
    @endif

    @if ($nextRound)
        <p class="text-sm text-gc-muted mb-4">
            {{ __('Next scheduled round') }}: <strong>{{ $nextRound->name }}</strong>
            ({{ $nextRound->start_at?->format('Y-m-d H:i') }})
        </p>
    @endif

    @if (count($overlapWarnings) > 0)
        <div class="gc-panel gc-panel-body mb-6 border border-amber-500/40 bg-amber-500/5">
            <p class="gc-label-tactical text-amber-400">{{ __('Schedule overlap warnings') }}</p>
            <ul class="mt-2 space-y-2 text-sm">
                @foreach ($overlapWarnings as $warning)
                    <li>
                        <a href="{{ route('admin.live-ops.show', $warning['item_a']) }}" class="text-gc-accent">{{ $warning['item_a']->title }}</a>
                        ↔
                        <a href="{{ route('admin.live-ops.show', $warning['item_b']) }}" class="text-gc-accent">{{ $warning['item_b']->title }}</a>
                        <span class="text-gc-muted">({{ $warning['item_a']->type->value }} / {{ $warning['item_b']->type->value }})</span>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="GET" action="{{ route('admin.live-ops.index') }}" class="gc-panel gc-panel-body mb-6 flex flex-wrap gap-3 items-end text-sm">
        <div>
            <label class="gc-label-tactical block mb-1">{{ __('Type') }}</label>
            <select name="type" class="gc-admin-input">
                <option value="">{{ __('All') }}</option>
                @foreach ($types as $type)
                    <option value="{{ $type->value }}" @selected(($filters['type'] ?? '') === $type->value)>{{ $type->label() }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="gc-label-tactical block mb-1">{{ __('Status') }}</label>
            <select name="status" class="gc-admin-input">
                <option value="">{{ __('All') }}</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="gc-label-tactical block mb-1">{{ __('From') }}</label>
            <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="gc-admin-input">
        </div>
        <div>
            <label class="gc-label-tactical block mb-1">{{ __('To') }}</label>
            <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="gc-admin-input">
        </div>
        <label class="flex items-center gap-2 pb-1">
            <input type="checkbox" name="include_past" value="1" @checked($filters['include_past'] ?? false)>
            <span>{{ __('Include past') }}</span>
        </label>
        <button type="submit" class="gc-admin-btn">{{ __('Filter') }}</button>
    </form>

    <div class="space-y-8">
        <section>
            <h2 class="gc-label-tactical mb-4">{{ __('Upcoming & active') }}</h2>
            @forelse ($upcomingGrouped as $month => $monthItems)
                <div class="mb-6">
                    <h3 class="font-tactical text-sm text-gc-muted mb-2">{{ \Illuminate\Support\Carbon::createFromFormat('Y-m', $month)->format('F Y') }}</h3>
                    <div class="gc-panel divide-y divide-gc-border">
                        @foreach ($monthItems as $item)
                            @include('admin.live-ops.partials.timeline-row', ['item' => $item])
                        @endforeach
                    </div>
                </div>
            @empty
                <p class="text-sm text-gc-muted">{{ __('No upcoming items.') }}</p>
            @endforelse
        </section>

        @if (($filters['include_past'] ?? false) && $pastGrouped->isNotEmpty())
            <section>
                <h2 class="gc-label-tactical mb-4">{{ __('Past') }}</h2>
                @foreach ($pastGrouped as $month => $monthItems)
                    <div class="mb-6">
                        <h3 class="font-tactical text-sm text-gc-muted mb-2">{{ \Illuminate\Support\Carbon::createFromFormat('Y-m', $month)->format('F Y') }}</h3>
                        <div class="gc-panel divide-y divide-gc-border opacity-80">
                            @foreach ($monthItems as $item)
                                @include('admin.live-ops.partials.timeline-row', ['item' => $item])
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </section>
        @endif
    </div>
</x-admin-layout>
