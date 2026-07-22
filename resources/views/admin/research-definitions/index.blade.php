<x-admin-layout>
    <x-slot name="header">
        @include('admin.partials.page-header', [
            'title' => __('Research definitions'),
            'action' => '<a href="'.route('admin.research-categories.index').'" class="gc-admin-btn mr-2">'.__('Categories').'</a>'
                .'<a href="'.route('admin.research-definitions.create').'" class="gc-admin-btn gc-admin-btn--primary">'.__('New').'</a>',
        ])
    </x-slot>
    <div class="gc-panel gc-panel-body"><table class="gc-admin-table"><thead><tr>
        <th>{{ __('Research') }}</th>
        <th>{{ __('Category') }}</th>
        <th>{{ __('Time') }}</th>
        <th></th>
    </tr></thead><tbody>
        @foreach ($definitions as $d)
            <tr>
                <td>{{ $d->title }} <span class="text-gc-muted text-xs font-mono">{{ $d->key }}</span></td>
                <td class="text-gc-muted text-sm">{{ $d->category?->name ?? '—' }}</td>
                <td class="gc-data">{{ $d->build_seconds }}s</td>
                <td class="text-right"><a href="{{ route('admin.research-definitions.edit', $d) }}" class="text-gc-accent">{{ __('Edit') }}</a></td>
            </tr>
        @endforeach
    </tbody></table>{{ $definitions->links() }}</div>
</x-admin-layout>
