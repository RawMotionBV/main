<x-commander-layout>
    <x-slot name="header">
        <x-commander-page-header
            :title="__('Help center')"
            :subtitle="__('Browse guides, FAQs and answers about Galactic Commander.')"
        />
    </x-slot>

    <div class="gc-page-wrap space-y-6">
        {{-- Search --}}
        <form method="GET" action="{{ route('help.index') }}" class="gc-panel gc-panel-body max-w-2xl">
            <label class="block space-y-1">
                <span class="gc-label-tactical block">{{ __('Search help articles') }}</span>
                <div class="flex gap-2">
                    <input type="text" name="q" value="{{ $query }}"
                           placeholder="{{ __('e.g. how to start a mission…') }}"
                           class="gc-admin-input flex-1" maxlength="200">
                    <button type="submit" class="gc-admin-btn gc-admin-btn--primary">{{ __('Search') }}</button>
                    @if ($query)
                        <a href="{{ route('help.index') }}" class="gc-admin-btn">{{ __('Clear') }}</a>
                    @endif
                </div>
            </label>
        </form>

        {{-- Search results --}}
        @if ($query !== '')
            <section class="gc-panel gc-panel-body">
                <h2 class="gc-section-title mb-4">
                    @if ($articles->isEmpty())
                        {{ __('No results for ":q"', ['q' => $query]) }}
                    @else
                        {{ __('Results for ":q"', ['q' => $query]) }}
                        <span class="gc-data ml-2 font-normal text-gc-muted text-sm">{{ $articles->count() }} {{ Str::plural('article', $articles->count()) }}</span>
                    @endif
                </h2>

                @forelse ($articles as $article)
                    <div class="border-b border-gc-border last:border-0 py-3">
                        <a href="{{ route('help.article', $article->slug) }}" class="font-tactical text-gc-text hover:text-gc-accent transition-colors">
                            {{ $article->title }}
                        </a>
                        <p class="text-xs text-gc-muted mt-0.5">
                            {{ $article->helpCategory->name }}
                            @if ($article->excerpt)
                                — {{ Str::limit($article->excerpt, 120) }}
                            @endif
                        </p>
                    </div>
                @empty
                    <p class="text-gc-muted text-sm py-4">{{ __('Try different keywords or browse a category below.') }}</p>
                @endforelse
            </section>
        @endif

        {{-- Category grid --}}
        @if ($query === '' || $articles->isEmpty())
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @forelse ($categories as $category)
                    @if ($category->published_articles_count > 0)
                        <a href="{{ route('help.category', $category->slug) }}"
                           class="gc-panel gc-panel-body hover:border-gc-accent transition-colors group block">
                            <p class="text-2xl mb-2">{{ $category->icon }}</p>
                            <h3 class="font-tactical text-gc-text group-hover:text-gc-accent transition-colors">{{ $category->name }}</h3>
                            @if ($category->description)
                                <p class="text-xs text-gc-muted mt-1 leading-relaxed">{{ Str::limit($category->description, 100) }}</p>
                            @endif
                            <p class="text-xs text-gc-muted mt-2 gc-data">{{ $category->published_articles_count }} {{ Str::plural('article', $category->published_articles_count) }}</p>
                        </a>
                    @endif
                @empty
                    <div class="col-span-3 gc-panel gc-panel-body">
                        <p class="text-gc-muted text-sm">{{ __('No help content is available yet. Check back soon.') }}</p>
                    </div>
                @endforelse
            </div>
        @endif

        <div class="text-center text-xs text-gc-muted pt-2">
            {{ __("Can't find what you need?") }}
            <a href="{{ route('support.create') }}" class="text-gc-accent hover:underline">{{ __('Submit a support ticket') }}</a>
        </div>
    </div>
</x-commander-layout>
