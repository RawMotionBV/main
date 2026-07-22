<x-admin-layout>
    <x-slot name="header">
        @include('admin.partials.page-header', ['title' => __('Ship templates'), 'action' => '<a href="'.route('admin.ship-templates.create').'" class="gc-admin-btn gc-admin-btn--primary">'.__('New').'</a>'])
    </x-slot>
    <div class="mb-3 flex justify-end">
        <x-admin.import-export-link module="ship-templates" />
    </div>
    <div class="gc-panel gc-panel-body"><table class="gc-admin-table"><tbody>
        @foreach ($templates as $t)
            <tr><td>{{ $t->name }}</td><td class="gc-data">{{ $t->build_duration_minutes }}m build</td><td class="text-right"><a href="{{ route('admin.ship-templates.edit', $t) }}" class="text-gc-accent">{{ __('Edit') }}</a></td></tr>
        @endforeach
    </tbody></table>{{ $templates->links() }}</div>
</x-admin-layout>
