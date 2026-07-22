<x-admin-layout>
    <x-slot name="header">
        @include('admin.partials.page-header', [
            'title' => $article->exists ? __('Edit article') : __('New article'),
        ])
    </x-slot>

    <form method="POST"
          action="{{ $article->exists ? route('admin.help.articles.update', $article) : route('admin.help.articles.store') }}"
          class="gc-panel gc-panel-body max-w-4xl space-y-5">
        @csrf
        @if ($article->exists) @method('PUT') @endif

        @if ($errors->any())
            <div class="text-gc-warning text-sm space-y-1">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <div class="grid md:grid-cols-2 gap-4">
            <label class="space-y-1">
                <span class="gc-label-tactical block">{{ __('Category') }}</span>
                <select name="help_category_id" class="gc-admin-input w-full" required>
                    <option value="">{{ __('Choose category…') }}</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}" @selected(old('help_category_id', $article->help_category_id) == $cat->id)>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </label>

            <label class="space-y-1">
                <span class="gc-label-tactical block">{{ __('Status') }}</span>
                <select name="status" class="gc-admin-input w-full" required>
                    @foreach (['draft' => __('Draft'), 'published' => __('Published'), 'archived' => __('Archived')] as $val => $label)
                        <option value="{{ $val }}" @selected(old('status', $article->status ?? 'draft') === $val)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
        </div>

        <label class="space-y-1 block">
            <span class="gc-label-tactical block">{{ __('Title') }}</span>
            <input type="text" name="title" value="{{ old('title', $article->title) }}"
                   class="gc-admin-input w-full" maxlength="255" required>
        </label>

        <label class="space-y-1 block">
            <span class="gc-label-tactical block">{{ __('Excerpt / summary') }}
                <span class="text-gc-muted font-normal">({{ __('shown in search results and category listings') }})</span>
            </span>
            <textarea name="excerpt" rows="2" class="gc-admin-input w-full" maxlength="500">{{ old('excerpt', $article->excerpt) }}</textarea>
        </label>

        <label class="space-y-1 block">
            <span class="gc-label-tactical block">{{ __('Body') }}
                <span class="text-gc-muted font-normal">({{ __('plain text — line breaks are preserved') }})</span>
            </span>
            <textarea name="body" rows="18" class="gc-admin-input w-full font-mono text-sm" required>{{ old('body', $article->body) }}</textarea>
        </label>

        <label class="space-y-1">
            <span class="gc-label-tactical block">{{ __('Sort order') }}</span>
            <input type="number" name="sort_order" value="{{ old('sort_order', $article->sort_order ?? 0) }}"
                   class="gc-admin-input w-32" min="0" max="9999">
        </label>

        <div class="flex flex-wrap gap-3">
            <button type="submit" class="gc-admin-btn gc-admin-btn--primary">{{ __('Save') }}</button>
            <a href="{{ route('admin.help.articles.index') }}" class="gc-admin-btn">{{ __('Cancel') }}</a>
            @if ($article->exists && $article->status === 'published')
                <a href="{{ route('help.article', $article->slug) }}" target="_blank" class="gc-admin-btn text-gc-muted">
                    {{ __('View live ↗') }}
                </a>
            @endif
        </div>
    </form>
</x-admin-layout>
