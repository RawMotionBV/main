<x-admin-layout>
    <x-slot name="header">
        @include('admin.partials.page-header', ['title' => __('Alliances')])
    </x-slot>

    <form method="GET" class="gc-panel gc-panel-body mb-6 flex flex-wrap gap-3 items-end">
        <label class="space-y-1">
            <span class="gc-label-tactical block">{{ __('Round') }}</span>
            <select name="game_round_id" class="gc-input" onchange="this.form.submit()">
                <option value="">{{ __('All') }}</option>
                @foreach ($rounds as $round)
                    <option value="{{ $round->id }}" @selected($selectedRoundId == $round->id)>{{ $round->name }}</option>
                @endforeach
            </select>
        </label>
    </form>

    <div class="gc-panel gc-panel-body overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="text-gc-muted text-left">
                <tr>
                    <th class="py-2">{{ __('Name') }}</th>
                    <th>{{ __('Round') }}</th>
                    <th>{{ __('Planet (sector)') }}</th>
                    <th>{{ __('Status') }}</th>
                    <th>{{ __('Season phase') }}</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($alliances as $alliance)
                    <tr class="border-t border-gc-border">
                        <td class="py-2">[{{ $alliance->tag }}] {{ $alliance->name }}</td>
                        <td>{{ $alliance->gameRound?->name }}</td>
                        <td>{{ $alliance->sector?->name }}</td>
                        <td>{{ $alliance->isActivated() ? __('Active') : __('Pending') }}</td>
                        <td class="text-xs text-gc-muted">{{ $alliance->gameRound?->seasonPhase()?->label() ?? '—' }}</td>
                        <td><a href="{{ route('admin.alliances.show', $alliance) }}" class="text-gc-accent">{{ __('View') }}</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="mt-4">{{ $alliances->links() }}</div>
    </div>
</x-admin-layout>
