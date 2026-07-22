<x-admin-layout>
    <x-slot name="header">
        @include('admin.partials.page-header', [
            'title' => __('Game rounds'),
            'action' => '<a href="'.route('admin.game-rounds.create').'" class="gc-admin-btn gc-admin-btn--primary">'.__('New round').'</a>',
        ])
    </x-slot>
    @if ($active)
        <p class="mb-4 text-sm text-gc-secondary">
            {{ __('Active round: :name until :end', ['name' => $active->name, 'end' => $active->end_at->format('Y-m-d H:i')]) }}
            — <a href="{{ route('admin.game-rounds.operations') }}" class="text-gc-accent hover:underline">{{ __('Season operations') }}</a>
        </p>
    @endif
    <div class="mb-3 flex justify-end">
        <x-admin.import-export-link module="game-rounds" />
    </div>
    <div class="gc-panel gc-panel-body overflow-x-auto">
        <table class="gc-admin-table">
            <thead><tr><th>{{ __('Name') }}</th><th>{{ __('Start') }}</th><th>{{ __('End') }}</th><th>{{ __('Weeks') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
            <tbody>
                @foreach ($rounds as $round)
                    <tr>
                        <td>{{ $round->name }}</td>
                        <td class="gc-data text-xs">{{ $round->start_at->format('Y-m-d') }}</td>
                        <td class="gc-data text-xs">{{ $round->end_at->format('Y-m-d') }}</td>
                        <td class="gc-data">{{ $round->duration_weeks }}</td>
                        <td>{{ $round->status }} @if($round->is_active) ★ @endif</td>
                        <td class="text-right"><a href="{{ route('admin.game-rounds.edit', $round) }}" class="text-gc-accent">{{ __('Edit') }}</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        {{ $rounds->links() }}
    </div>
</x-admin-layout>
