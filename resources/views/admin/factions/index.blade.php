<x-admin-layout>
    <x-slot name="header">
        @include('admin.partials.page-header', [
            'title' => __('Factions'),
            'action' => '<a href="'.route('admin.factions.create').'" class="gc-admin-btn gc-admin-btn--primary">'.__('New faction').'</a>',
        ])
    </x-slot>
    <div class="mb-3 flex justify-end">
        <x-admin.import-export-link module="factions" />
    </div>
    <div class="gc-panel gc-panel-body overflow-x-auto">
        <table class="gc-admin-table">
            <thead><tr><th>{{ __('Name') }}</th><th>{{ __('Slug') }}</th><th>{{ __('Playable') }}</th><th></th></tr></thead>
            <tbody>
                @foreach ($factions as $faction)
                    <tr>
                        <td>{{ $faction->name }}</td>
                        <td class="text-gc-muted">{{ $faction->slug }}</td>
                        <td>{{ $faction->is_playable ? __('Yes') : __('No') }}</td>
                        <td class="text-right"><a href="{{ route('admin.factions.edit', $faction) }}" class="text-gc-accent">{{ __('Edit') }}</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        {{ $factions->links() }}
    </div>
</x-admin-layout>
