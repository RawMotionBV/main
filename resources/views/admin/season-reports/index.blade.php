<x-admin-layout>
    <x-slot name="header">
        @include('admin.partials.page-header', ['title' => __('Archived season reports')])
    </x-slot>

    <p class="text-sm text-gc-muted mb-6 max-w-3xl">
        {{ __('Completed rounds with frozen standings and recap data. The active season is not listed here — use end-of-season preview from Season operations.') }}
    </p>

    <section class="gc-panel gc-panel-body overflow-x-auto">
        <table class="gc-admin-table text-sm">
            <thead>
                <tr>
                    <th>{{ __('Season') }}</th>
                    <th>{{ __('Archived') }}</th>
                    <th>{{ __('Report') }}</th>
                    <th>{{ __('Rewards') }}</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($archives as $archive)
                    @php($round = $archive->gameRound)
                    <tr>
                        <td>
                            {{ $round?->name ?? __('Round #:id', ['id' => $archive->game_round_id]) }}
                            <span class="text-gc-muted text-xs">#{{ $round?->sequence }}</span>
                        </td>
                        <td class="text-xs gc-data">{{ $archive->archived_at->format('Y-m-d H:i') }}</td>
                        <td>
                            @if ($archive->report_finalized_at)
                                <span class="text-emerald-400/90 text-xs">{{ __('Finalized') }}</span>
                            @else
                                <span class="text-gc-muted text-xs">{{ __('—') }}</span>
                            @endif
                        </td>
                        <td>
                            @if ($archive->rewards_assigned_at)
                                <span class="text-emerald-400/90 text-xs">{{ $archive->rewards_assigned_at->format('Y-m-d') }}</span>
                            @else
                                <span class="text-amber-300/90 text-xs">{{ __('Not assigned') }}</span>
                            @endif
                        </td>
                        <td class="text-right">
                            @if ($round)
                                <a href="{{ route('admin.game-rounds.archive', $round) }}" class="text-gc-accent hover:underline">{{ __('Open report') }}</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-gc-muted py-6">{{ __('No archived seasons yet. Run rollover to archive the current round.') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        <div class="mt-4">{{ $archives->links() }}</div>
    </section>

    <a href="{{ route('admin.game-rounds.operations') }}" class="inline-block mt-6 text-sm text-gc-accent hover:underline">← {{ __('Season operations') }}</a>
</x-admin-layout>
