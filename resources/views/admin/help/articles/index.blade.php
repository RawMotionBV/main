<x-admin-layout>
    <x-slot name="header">
        @include('admin.partials.page-header', ['title' => __('Help center — articles')])
    </x-slot>

    <div class="mb-4 flex items-center justify-between">
        <p class="text-xs text-gc-muted">{{ __('Create and manage help articles visible to players in the help center.') }}</p>
        <div class="flex gap-2">
            <a href="{{ route('admin.help.categories.index') }}" class="gc-admin-btn text-xs">{{ __('Manage categories') }}</a>
            <a href="{{ route('admin.help.articles.create') }}" class="gc-admin-btn gc-admin-btn--primary text-xs">{{ __('New article') }}</a>
        </div>
    </div>

    @if (session('success'))
        <div class="gc-panel gc-panel-body border-l-2 border-gc-positive mb-4">
            <p class="text-sm text-gc-positive">{{ session('success') }}</p>
        </div>
    @endif

    {{-- Filters --}}
    <form method="GET" action="{{ route('admin.help.articles.index') }}" class="gc-panel gc-panel-body mb-5 flex flex-wrap gap-4 items-end text-sm">
        <label class="space-y-1">
            <span class="gc-label-tactical block">{{ __('Category') }}</span>
            <select name="category" class="gc-admin-input">
                <option value="">{{ __('All categories') }}</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat->id }}" @selected((string) $categoryFilter === (string) $cat->id)>{{ $cat->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="space-y-1">
            <span class="gc-label-tactical block">{{ __('Status') }}</span>
            <select name="status" class="gc-admin-input">
                <option value="">{{ __('All statuses') }}</option>
                @foreach (['draft', 'published', 'archived'] as $s)
                    <option value="{{ $s }}" @selected($statusFilter === $s)>{{ ucfirst($s) }}</option>
                @endforeach
            </select>
        </label>
        <button type="submit" class="gc-admin-btn gc-admin-btn--primary">{{ __('Filter') }}</button>
        @if ($categoryFilter || $statusFilter)
            <a href="{{ route('admin.help.articles.index') }}" class="gc-admin-btn">{{ __('Clear') }}</a>
        @endif
    </form>

    <section class="gc-panel gc-panel-body overflow-x-auto">
        <table class="gc-admin-table text-sm">
            <thead>
                <tr>
                    <th>{{ __('Order') }}</th>
                    <th>{{ __('Title') }}</th>
                    <th>{{ __('Category') }}</th>
                    <th>{{ __('Status') }}</th>
                    <th>{{ __('Views') }}</th>
                    <th>{{ __('Published') }}</th>
                    <th>{{ __('Updated') }}</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($articles as $article)
                    <tr>
                        <td class="gc-data">{{ $article->sort_order }}</td>
                        <td>
                            {{ $article->title }}
                            @if ($article->status === 'published')
                                <a href="{{ route('help.article', $article->slug) }}" target="_blank"
                                   class="text-xs text-gc-muted hover:text-gc-accent ml-2" title="{{ __('View live') }}">↗</a>
                            @endif
                        </td>
                        <td>{{ $article->helpCategory->name }}</td>
                        <td>
                            @php
                                $statusColors = ['published' => 'text-gc-positive', 'draft' => 'text-gc-muted', 'archived' => 'text-gc-warning'];
                            @endphp
                            <span class="text-xs {{ $statusColors[$article->status] ?? 'text-gc-muted' }}">{{ ucfirst($article->status) }}</span>
                        </td>
                        <td class="gc-data">{{ number_format($article->view_count) }}</td>
                        <td>{{ $article->published_at?->format('Y-m-d') ?? '—' }}</td>
                        <td>{{ $article->updated_at->format('Y-m-d') }}</td>
                        <td class="text-right space-x-3">
                            <a href="{{ route('admin.help.articles.edit', $article) }}" class="text-gc-accent hover:underline text-xs">{{ __('Edit') }}</a>
                            <form method="POST" action="{{ route('admin.help.articles.destroy', $article) }}" class="inline"
                                  onsubmit="return confirm('{{ __('Delete this article?') }}')">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-gc-warning hover:underline text-xs">{{ __('Delete') }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-gc-muted py-6">{{ __('No articles found.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="mt-4">{{ $articles->links() }}</div>
    </section>
</x-admin-layout>
