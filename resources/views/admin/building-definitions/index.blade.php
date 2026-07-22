<x-admin-layout>
    <x-slot name="header">
        @include('admin.partials.page-header', ['title' => __('Building definitions')])
    </x-slot>
    <div class="gc-panel gc-panel-body">
        <div class="flex justify-between items-center mb-4">
            <p class="text-sm text-gc-muted">{{ __('Planet construction catalog') }}</p>
            <a href="{{ route('admin.building-definitions.create') }}" class="gc-admin-btn gc-admin-btn--primary text-xs">{{ __('New definition') }}</a>
        </div>
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-gc-muted border-b border-gc-border">
                    <th class="py-2">{{ __('Key') }}</th>
                    <th>{{ __('Name') }}</th>
                    <th>{{ __('Max lvl') }}</th>
                    <th>{{ __('Active') }}</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($definitions as $definition)
                    <tr class="border-b border-gc-border/50">
                        <td class="py-2 font-mono text-xs">{{ $definition->key }}</td>
                        <td>{{ $definition->name }}</td>
                        <td>{{ $definition->max_level }}</td>
                        <td>{{ $definition->is_active ? __('Yes') : __('No') }}</td>
                        <td class="text-right">
                            <a href="{{ route('admin.building-definitions.edit', $definition) }}" class="text-gc-accent hover:underline">{{ __('Edit') }}</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="mt-4">{{ $definitions->links() }}</div>
    </div>
</x-admin-layout>
