<x-admin-layout>
    <x-slot name="header">
        @include('admin.partials.page-header', ['title' => __('Ship build definitions'), 'action' => '<a href="'.route('admin.ship-definitions.create').'" class="gc-admin-btn gc-admin-btn--primary">'.__('New').'</a>'])
    </x-slot>
    <div class="gc-panel gc-panel-body"><table class="gc-admin-table"><tbody>
        @foreach ($definitions as $d)
            <tr>
                <td>{{ $d->name }} <span class="text-gc-muted text-xs font-mono">{{ $d->key }}</span></td>
                <td class="gc-data">{{ $d->build_seconds }}s</td>
                <td class="text-right"><a href="{{ route('admin.ship-definitions.edit', $d) }}" class="text-gc-accent">{{ __('Edit') }}</a></td>
            </tr>
        @endforeach
    </tbody></table>{{ $definitions->links() }}</div>
</x-admin-layout>
