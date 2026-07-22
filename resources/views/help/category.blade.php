<x-commander-layout>
    <x-slot name="header">
        <x-commander-page-header
            :title="$helpCategory->icon . ' ' . $helpCategory->name"
            :subtitle="$helpCategory->description ?? __('Browse articles in this category.')"
        />
    </x-slot>

    <div class="gc-page-wrap space-y-6">
        {{-- Breadcrumb --}}
        <p class="text-xs text-gc-muted">
            <a href="{{ route('help.index') }}" class="hover:text-gc-accent">{{ __('Help center') }}</a>
            <span class="mx-1">›</span>
            <span>{{ $helpCategory->name }}</span>
        </p>

        <div class="grid lg:grid-cols-[1fr_220px] gap-6">
            {{-- Articles --}}
            <section>
                @forelse ($articles as $article)
                    <a href="{{ route('help.article', $article->slug) }}"
                       class="gc-panel gc-panel-body block mb-3 hover:border-gc-accent transition-colors group">
                        <h3 class="font-tactical text-gc-text group-hover:text-gc-accent transition-colors">{{ $article->title }}</h3>
                        @if ($article->excerpt)
                            <p class="text-sm text-gc-muted mt-1 leading-relaxed">{{ Str::limit($article->excerpt, 160) }}</p>
                        @endif
                    </a>
                @empty
                    <div class="gc-panel gc-panel-body">
                        <p class="text-gc-muted">{{ __('No articles in this category yet.') }}</p>
                    </div>
                @endforelse
            </section>

            {{-- Other categories --}}
            <aside class="space-y-2">
                <p class="gc-label-tactical text-xs mb-3">{{ __('All categories') }}</p>
                @foreach ($categories as $cat)
                    @if ($cat->published_articles_count > 0)
                        <a href="{{ route('help.category', $cat->slug) }}"
                           @class(['block text-sm px-3 py-2 rounded transition-colors', 'text-gc-accent font-semibold' => $cat->id === $helpCategory->id, 'text-gc-muted hover:text-gc-text' => $cat->id !== $helpCategory->id])>
                            {{ $cat->icon }} {{ $cat->name }}
                        </a>
                    @endif
                @endforeach
            </aside>
        </div>
    </div>
</x-commander-layout>
