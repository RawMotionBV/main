<x-admin-layout>
    <x-slot name="header">
        @include('admin.partials.page-header', ['title' => __('Encounters'), 'action' => '<a href="'.route('admin.encounters.create').'" class="gc-admin-btn gc-admin-btn--primary">'.__('New').'</a>'])
    </x-slot>
    <div class="mb-3 flex justify-end">
        <x-admin.import-export-link module="encounters" />
    </div>
    <div class="gc-panel gc-panel-body"><table class="gc-admin-table"><tbody>
        @foreach ($encounters as $e)
            <tr><td>{{ $e->title }}</td><td class="text-right"><a href="{{ route('admin.encounters.edit', $e) }}" class="text-gc-accent">{{ __('Edit') }}</a></td></tr>
        @endforeach
    </tbody></table>{{ $encounters->links() }}</div>
</x-admin-layout>
