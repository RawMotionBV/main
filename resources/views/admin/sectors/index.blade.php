<x-admin-layout>
    <x-slot name="header">
        @include('admin.partials.page-header', [
            'title' => __('Sectors'),
            'action' => '<a href="'.route('admin.sectors.create').'" class="gc-admin-btn gc-admin-btn--primary">'.__('New sector').'</a>',
        ])
    </x-slot>
    <div class="mb-3 flex justify-end">
        <x-admin.import-export-link module="sectors" />
    </div>
    <div class="gc-panel gc-panel-body overflow-x-auto">
        <table class="gc-admin-table">
            <thead><tr><th>{{ __('Name') }}</th><th>{{ __('Danger') }}</th><th>{{ __('Focus') }}</th><th></th></tr></thead>
            <tbody>
                @foreach ($sectors as $sector)
                    <tr>
                        <td>{{ $sector->name }}</td>
                        <td>{{ $sector->danger_level->value }}</td>
                        <td>{{ $sector->resource_focus->value }}</td>
                        <td class="text-right"><a href="{{ route('admin.sectors.edit', $sector) }}" class="text-gc-accent">{{ __('Edit') }}</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        {{ $sectors->links() }}
    </div>
</x-admin-layout>
