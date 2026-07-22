<x-admin-layout>
    <x-slot name="header">
        @include('admin.partials.page-header', [
            'title' => $article->exists ? __('Edit article') : __('New article'),
            'action' => $article->exists && $article->isPublished()
                ? '<a href="'.route('news.show', $article->slug).'" target="_blank" class="gc-admin-btn">'.__('View public ↗').'</a>'
                : null,
        ])
    </x-slot>

    <form method="POST"
          action="{{ $article->exists ? route('admin.content-articles.update', $article) : route('admin.content-articles.store') }}"
          enctype="multipart/form-data"
          class="gc-panel gc-panel-body max-w-4xl space-y-5">
        @csrf
        @if ($article->exists) @method('PUT') @endif

        @if (session('status'))
            <p class="text-sm text-gc-accent">{{ session('status') }}</p>
        @endif

        @if ($errors->any())
            <div class="text-gc-warning text-sm space-y-1">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <div class="grid md:grid-cols-2 gap-4">
            <label class="space-y-1">
                <span class="gc-label-tactical block">{{ __('Content type') }}</span>
                <select name="content_type" class="gc-admin-input w-full" required>
                    @foreach ($contentTypes as $type)
                        <option value="{{ $type->value }}" @selected(old('content_type', $article->content_type?->value ?? 'news') === $type->value)>{{ $type->label() }}</option>
                    @endforeach
                </select>
            </label>

            <label class="space-y-1">
                <span class="gc-label-tactical block">{{ __('Status') }}</span>
                <select name="status" class="gc-admin-input w-full" required>
                    @foreach (['draft' => __('Draft'), 'published' => __('Published')] as $val => $label)
                        <option value="{{ $val }}" @selected(old('status', $article->status ?? 'draft') === $val)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
        </div>

        <div class="grid md:grid-cols-2 gap-4">
            <label class="space-y-1">
                <span class="gc-label-tactical block">{{ __('Category') }}
                    <span class="text-gc-muted font-normal">({{ __('optional label') }})</span>
                </span>
                <input type="text" name="category" value="{{ old('category', $article->category) }}"
                       class="gc-admin-input w-full" maxlength="120">
            </label>

            <label class="space-y-1">
                <span class="gc-label-tactical block">{{ __('Publish at') }}
                    <span class="text-gc-muted font-normal">({{ __('optional; defaults to now when publishing') }})</span>
                </span>
                <input type="datetime-local" name="published_at"
                       value="{{ old('published_at', $article->published_at?->format('Y-m-d\TH:i')) }}"
                       class="gc-admin-input w-full">
            </label>
        </div>

        <label class="flex items-center gap-2">
            <input type="checkbox" name="is_featured" value="1" class="rounded border-gc-border"
                   @checked(old('is_featured', $article->is_featured))>
            <span class="gc-label-tactical">{{ __('Featured on news index') }}</span>
        </label>

        <label class="space-y-1 block">
            <span class="gc-label-tactical block">{{ __('Title') }}</span>
            <input type="text" name="title" value="{{ old('title', $article->title) }}"
                   class="gc-admin-input w-full" maxlength="255" required>
        </label>

        <label class="space-y-1 block">
            <span class="gc-label-tactical block">{{ __('Excerpt') }}</span>
            <textarea name="excerpt" rows="2" class="gc-admin-input w-full" maxlength="500">{{ old('excerpt', $article->excerpt) }}</textarea>
        </label>

        <label class="space-y-1 block">
            <span class="gc-label-tactical block">{{ __('Body') }}
                <span class="text-gc-muted font-normal">({{ __('Markdown') }})</span>
            </span>
            <textarea name="body" rows="18" class="gc-admin-input w-full font-mono text-sm" required>{{ old('body', $article->body) }}</textarea>
        </label>

        <div class="grid md:grid-cols-2 gap-4">
            <label class="space-y-1 block">
                <span class="gc-label-tactical block">{{ __('Meta title') }}</span>
                <input type="text" name="meta_title" value="{{ old('meta_title', $article->meta_title) }}"
                       class="gc-admin-input w-full" maxlength="255">
            </label>
            <label class="space-y-1 block">
                <span class="gc-label-tactical block">{{ __('Meta description') }}</span>
                <input type="text" name="meta_description" value="{{ old('meta_description', $article->meta_description) }}"
                       class="gc-admin-input w-full" maxlength="500">
            </label>
        </div>

        <div class="space-y-2">
            <span class="gc-label-tactical block">{{ __('Featured image') }}</span>
            @if ($article->featuredImageUrl())
                <img src="{{ $article->featuredImageUrl() }}" alt="" class="max-h-40 rounded border border-gc-border">
                <label class="flex items-center gap-2 text-sm text-gc-muted">
                    <input type="checkbox" name="remove_featured_image" value="1" class="rounded border-gc-border">
                    {{ __('Remove current image') }}
                </label>
            @endif
            <input type="file" name="featured_image" accept="image/*" class="gc-admin-input w-full text-sm">
        </div>

        <div class="flex flex-wrap gap-3">
            <button type="submit" class="gc-admin-btn gc-admin-btn--primary">{{ __('Save') }}</button>
            <a href="{{ route('admin.content-articles.index') }}" class="gc-admin-btn">{{ __('Cancel') }}</a>
            @if ($article->exists && $article->isPublished())
                <a href="{{ route('news.show', $article->slug) }}" target="_blank" class="gc-admin-btn text-gc-muted">
                    {{ __('View live ↗') }}
                </a>
            @endif
        </div>
    </form>
</x-admin-layout>
