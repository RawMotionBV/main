<x-admin-layout>
    <x-slot name="header">
        @include('admin.partials.page-header', ['title' => __('World events'), 'action' => '<a href="'.route('admin.world-events.create').'" class="gc-admin-btn gc-admin-btn--primary">'.__('New').'</a>'])
    </x-slot>
    <div class="mb-3 flex justify-end">
        <x-admin.import-export-link module="world-events" />
    </div>
    <div class="gc-panel gc-panel-body"><table class="gc-admin-table"><tbody>
        @foreach ($events as $e)
            <tr><td>{{ $e->title }}</td><td>{{ $e->event_type->value }}</td><td class="text-right"><a href="{{ route('admin.world-events.edit', $e) }}" class="text-gc-accent">{{ __('Edit') }}</a></td></tr>
        @endforeach
    </tbody></table>{{ $events->links() }}</div>
</x-admin-layout>
