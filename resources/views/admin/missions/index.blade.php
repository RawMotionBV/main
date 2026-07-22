<x-admin-layout>
    <x-slot name="header">
        @include('admin.partials.page-header', [
            'title' => __('Missions'),
            'action' => '<a href="'.route('admin.missions.create').'" class="gc-admin-btn gc-admin-btn--primary">'.__('New mission').'</a>',
        ])
    </x-slot>

    <div class="mb-3 flex justify-end">
        <x-admin.import-export-link module="missions" />
    </div>

    <div class="gc-panel gc-panel-body overflow-x-auto">
        <table class="gc-admin-table">
            <thead>
                <tr>
                    <th>{{ __('Title') }}</th>
                    <th>{{ __('Duration') }}</th>
                    <th>{{ __('Risk') }}</th>
                    <th>{{ __('Rewards') }}</th>
                    <th>{{ __('Status') }}</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($missions as $mission)
                    <tr>
                        <td class="font-medium text-gc-text">{{ $mission->title }}</td>
                        <td class="gc-data">{{ $mission->duration_minutes }}m</td>
                        <td>{{ $mission->risk_level->value }}</td>
                        <td class="text-xs text-gc-secondary gc-data">
                            {{ $mission->reward_credits }} CR · {{ $mission->reward_iron }} Fe
                        </td>
                        <td>
                            @if ($mission->is_active)
                                <span class="gc-badge gc-badge--ready">{{ __('Active') }}</span>
                            @else
                                <span class="gc-badge gc-badge--blocked">{{ __('Off') }}</span>
                            @endif
                        </td>
                        <td class="text-right whitespace-nowrap">
                            <a href="{{ route('admin.missions.edit', $mission) }}" class="text-gc-accent hover:underline">{{ __('Edit') }}</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-gc-muted py-6 text-center">{{ __('No missions yet.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="mt-4">{{ $missions->links() }}</div>
    </div>
</x-admin-layout>
