<x-admin-layout>
    <x-slot name="header">
        @include('admin.partials.page-header', ['title' => __('Help center — categories')])
    </x-slot>

    <div class="mb-4 flex items-center justify-between">
        <p class="text-xs text-gc-muted">{{ __('Organize help articles into categories players can browse.') }}</p>
        <div class="flex gap-2">
            <a href="{{ route('admin.help.articles.index') }}" class="gc-admin-btn text-xs">{{ __('Manage articles') }}</a>
            <a href="{{ route('admin.help.categories.create') }}" class="gc-admin-btn gc-admin-btn--primary text-xs">{{ __('New category') }}</a>
        </div>
    </div>

    @if (session('success'))
        <div class="gc-panel gc-panel-body border-l-2 border-gc-positive mb-4">
            <p class="text-sm text-gc-positive">{{ session('success') }}</p>
        </div>
    @endif
    @if (session('error'))
        <div class="gc-panel gc-panel-body border-l-2 border-gc-warning mb-4">
            <p class="text-sm text-gc-warning">{{ session('error') }}</p>
        </div>
    @endif

    <section class="gc-panel gc-panel-body overflow-x-auto">
        <table class="gc-admin-table text-sm">
            <thead>
                <tr>
                    <th>{{ __('Order') }}</th>
                    <th>{{ __('Icon') }}</th>
                    <th>{{ __('Name') }}</th>
                    <th>{{ __('Slug') }}</th>
                    <th>{{ __('Articles') }}</th>
                    <th>{{ __('Published') }}</th>
                    <th>{{ __('Active') }}</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($categories as $category)
                    <tr>
                        <td class="gc-data">{{ $category->sort_order }}</td>
                        <td>{{ $category->icon }}</td>
                        <td>{{ $category->name }}</td>
                        <td class="gc-data text-gc-muted">{{ $category->slug }}</td>
                        <td class="gc-data">{{ $category->articles_count }}</td>
                        <td class="gc-data">{{ $category->published_articles_count }}</td>
                        <td>
                            @if ($category->is_active)
                                <span class="text-gc-positive text-xs">{{ __('Yes') }}</span>
                            @else
                                <span class="text-gc-muted text-xs">{{ __('No') }}</span>
                            @endif
                        </td>
                        <td class="text-right space-x-3">
                            <a href="{{ route('admin.help.categories.edit', $category) }}" class="text-gc-accent hover:underline text-xs">{{ __('Edit') }}</a>
                            <form method="POST" action="{{ route('admin.help.categories.destroy', $category) }}" class="inline"
                                  onsubmit="return confirm('{{ __('Delete this category?') }}')">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-gc-warning hover:underline text-xs">{{ __('Delete') }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-gc-muted py-6">{{ __('No categories yet. Create one to get started.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>
</x-admin-layout>
