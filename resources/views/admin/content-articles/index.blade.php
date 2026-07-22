<x-admin-layout>
    <x-slot name="header">
        @include('admin.partials.page-header', [
            'title' => __('News & content'),
            'action' => '<a href="'.route('admin.content-articles.create').'" class="gc-admin-btn gc-admin-btn--primary">'.__('New article').'</a>',
        ])
    </x-slot>

    <form method="GET" class="mb-4 flex flex-wrap gap-3 items-end text-sm">
        <label class="space-y-1">
            <span class="gc-label-tactical block">{{ __('Status') }}</span>
            <select name="status" class="gc-admin-input">
                <option value="">{{ __('All') }}</option>
                @foreach (['draft', 'published'] as $status)
                    <option value="{{ $status }}" @selected($statusFilter === $status)>{{ ucfirst($status) }}</option>
                @endforeach
            </select>
        </label>
        <label class="space-y-1">
            <span class="gc-label-tactical block">{{ __('Type') }}</span>
            <select name="content_type" class="gc-admin-input">
                <option value="">{{ __('All') }}</option>
                @foreach ($contentTypes as $type)
                    <option value="{{ $type->value }}" @selected($typeFilter === $type->value)>{{ $type->label() }}</option>
                @endforeach
            </select>
        </label>
        <button type="submit" class="gc-admin-btn">{{ __('Filter') }}</button>
    </form>

    <div class="gc-panel gc-panel-body overflow-x-auto">
        <table class="gc-admin-table">
            <thead>
                <tr>
                    <th>{{ __('Title') }}</th>
                    <th>{{ __('Type') }}</th>
                    <th>{{ __('Status') }}</th>
                    <th>{{ __('Published') }}</th>
                    <th>{{ __('Author') }}</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($articles as $article)
                    <tr>
                        <td class="font-medium text-gc-text">
                            {{ $article->title }}
                            @if ($article->is_featured)
                                <span class="gc-badge gc-badge--ready ml-1">{{ __('Featured') }}</span>
                            @endif
                        </td>
                        <td>{{ $article->content_type->label() }}</td>
                        <td>
                            @if ($article->status === 'published')
                                <span class="gc-badge gc-badge--ready">{{ __('Published') }}</span>
                            @else
                                <span class="gc-badge gc-badge--blocked">{{ __('Draft') }}</span>
                            @endif
                        </td>
                        <td class="gc-data text-xs text-gc-secondary">
                            {{ $article->published_at?->format('Y-m-d H:i') ?? '—' }}
                        </td>
                        <td class="text-sm text-gc-secondary">{{ $article->author?->name }}</td>
                        <td class="text-right whitespace-nowrap space-x-2">
                            <a href="{{ route('admin.content-articles.edit', $article) }}" class="text-gc-accent hover:underline">{{ __('Edit') }}</a>
                            <form method="POST" action="{{ route('admin.content-articles.destroy', $article) }}" class="inline"
                                  onsubmit="return confirm(@js(__('Delete this article?')))">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-gc-warning hover:underline">{{ __('Delete') }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-gc-muted py-6 text-center">{{ __('No articles yet.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="mt-4">{{ $articles->links() }}</div>
    </div>
</x-admin-layout>
