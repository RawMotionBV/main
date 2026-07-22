<x-commander-layout>
    <x-slot name="header">
        <x-commander-page-header
            :title="$article->title"
            :subtitle="$article->helpCategory->name"
        />
    </x-slot>

    <div class="gc-page-wrap">
        <div class="grid lg:grid-cols-[1fr_220px] gap-6">
            {{-- Article body --}}
            <article>
                {{-- Breadcrumb --}}
                <p class="text-xs text-gc-muted mb-4">
                    <a href="{{ route('help.index') }}" class="hover:text-gc-accent">{{ __('Help center') }}</a>
                    <span class="mx-1">›</span>
                    <a href="{{ route('help.category', $article->helpCategory->slug) }}" class="hover:text-gc-accent">{{ $article->helpCategory->name }}</a>
                    <span class="mx-1">›</span>
                    <span>{{ $article->title }}</span>
                </p>

                <div class="gc-panel gc-panel-body prose prose-invert prose-sm max-w-none
                    prose-headings:font-tactical prose-headings:text-gc-text
                    prose-p:text-gc-muted prose-li:text-gc-muted
                    prose-a:text-gc-accent hover:prose-a:underline
                    prose-strong:text-gc-text prose-code:text-gc-accent">
                    {!! nl2br(e($article->body)) !!}
                </div>

                <div class="mt-4 text-xs text-gc-muted flex gap-4">
                    @if ($article->published_at)
                        <span>{{ __('Published') }}: {{ $article->published_at->format('Y-m-d') }}</span>
                    @endif
                    @if ($article->updated_at && $article->updated_at->ne($article->created_at))
                        <span>{{ __('Updated') }}: {{ $article->updated_at->format('Y-m-d') }}</span>
                    @endif
                </div>

                <div class="mt-6">
                    <a href="{{ route('help.category', $article->helpCategory->slug) }}" class="gc-admin-btn text-xs">
                        ← {{ __('Back to :cat', ['cat' => $article->helpCategory->name]) }}
                    </a>
                </div>
            </article>

            {{-- Sidebar: related articles --}}
            @if ($relatedArticles->isNotEmpty())
                <aside>
                    <p class="gc-label-tactical text-xs mb-3">{{ __('Related articles') }}</p>
                    <div class="space-y-2">
                        @foreach ($relatedArticles as $related)
                            <a href="{{ route('help.article', $related->slug) }}"
                               class="block text-sm text-gc-muted hover:text-gc-accent transition-colors py-1 border-b border-gc-border last:border-0">
                                {{ $related->title }}
                            </a>
                        @endforeach
                    </div>

                    <div class="mt-6 pt-4 border-t border-gc-border">
                        <p class="text-xs text-gc-muted mb-2">{{ __("Still need help?") }}</p>
                        <a href="{{ route('support.create') }}" class="gc-admin-btn gc-admin-btn--primary text-xs w-full text-center block">
                            {{ __('Submit a support ticket') }}
                        </a>
                    </div>
                </aside>
            @endif
        </div>
    </div>
</x-commander-layout>
