<x-admin-layout>
    <x-slot name="header">
        @include('admin.partials.page-header', [
            'title' => __('Research categories'),
            'action' => '<a href="'.route('admin.research-definitions.index').'" class="gc-admin-btn mr-2">'.__('Definitions').'</a>'
                .'<a href="'.route('admin.research-categories.create').'" class="gc-admin-btn gc-admin-btn--primary">'.__('New').'</a>',
        ])
    </x-slot>
    <div class="gc-panel gc-panel-body"><table class="gc-admin-table"><tbody>
        @foreach ($categories as $c)
            <tr>
                <td>{{ $c->name }} <span class="text-gc-muted text-xs font-mono">{{ $c->key }}</span></td>
                <td class="gc-data">{{ $c->sort_order }}</td>
                <td class="text-right"><a href="{{ route('admin.research-categories.edit', $c) }}" class="text-gc-accent">{{ __('Edit') }}</a></td>
            </tr>
        @endforeach
    </tbody></table>{{ $categories->links() }}</div>
</x-admin-layout>
