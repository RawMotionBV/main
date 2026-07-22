<x-admin-layout>
    <x-slot name="header">
        @include('admin.partials.page-header', [
            'title' => __('Mining operations'),
            'action' => '<a href="'.route('admin.mining-actions.create').'" class="gc-admin-btn gc-admin-btn--primary">'.__('New operation').'</a>',
        ])
    </x-slot>
    <div class="mb-3 flex justify-end">
        <x-admin.import-export-link module="mines" />
    </div>
    <div class="gc-panel gc-panel-body overflow-x-auto">
        <table class="gc-admin-table">
            <thead><tr><th>{{ __('Key') }}</th><th>{{ __('Title') }}</th><th>{{ __('Cooldown') }}</th><th>{{ __('Build') }}</th><th>{{ __('Research') }}</th><th></th></tr></thead>
            <tbody>
                @foreach ($actions as $action)
                    <tr>
                        <td class="font-mono text-xs">{{ $action->key }}</td>
                        <td>{{ $action->title }}</td>
                        <td class="gc-data">{{ $action->cooldown_minutes }}m</td>
                        <td class="gc-data">{{ $action->build_duration_minutes }}m</td>
                        <td class="gc-data">{{ $action->research_duration_minutes }}m</td>
                        <td class="text-right"><a href="{{ route('admin.mining-actions.edit', $action) }}" class="text-gc-accent">{{ __('Edit') }}</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        {{ $actions->links() }}
    </div>
</x-admin-layout>
