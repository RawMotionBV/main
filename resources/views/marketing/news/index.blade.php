@extends('layouts.marketing')

@section('title', config('app.name') . ' — News & updates')
@section('meta_description', 'Latest news, updates, guides, and devlogs from the Galactic Commander team.')
@section('canonical', route('news.index'))

@section('content')
    <section class="py-12 sm:py-16 border-b border-gc-border/60">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
            <h1 class="font-tactical text-3xl sm:text-4xl font-semibold text-gc-text">News &amp; updates</h1>
            <p class="mt-3 text-gc-muted max-w-2xl">
                Patch notes, guides, events, and behind-the-scenes devlogs from the command deck.
            </p>

            <div class="mt-8 flex flex-wrap gap-2 text-sm" aria-label="{{ __('Filter by type') }}">
                <a href="{{ route('news.index') }}"
                   @class([
                       'rounded-full px-3 py-1 border transition-colors',
                       $typeFilter === null ? 'border-gc-accent/60 bg-gc-accent/10 text-gc-accent' : 'border-gc-border text-gc-secondary hover:border-gc-accent/40',
                   ])>
                    All
                </a>
                @foreach ($contentTypes as $type)
                    <a href="{{ route('news.index', ['content_type' => $type->value]) }}"
                       @class([
                           'rounded-full px-3 py-1 border transition-colors',
                           $typeFilter === $type->value ? 'border-gc-accent/60 bg-gc-accent/10 text-gc-accent' : 'border-gc-border text-gc-secondary hover:border-gc-accent/40',
                       ])>
                        {{ $type->label() }}
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    @if ($featured)
        <section class="py-10 sm:py-12" aria-labelledby="featured-article">
            <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                <h2 id="featured-article" class="gc-label-tactical text-gc-muted mb-4">Featured</h2>
                <article class="gc-panel overflow-hidden lg:grid lg:grid-cols-2 lg:gap-0">
                    @if ($featured->featuredImageUrl())
                        <div class="aspect-[16/9] lg:aspect-auto lg:min-h-[280px] bg-gc-s3">
                            <img src="{{ $featured->featuredImageUrl() }}" alt="" class="h-full w-full object-cover">
                        </div>
                    @endif
                    <div class="p-6 sm:p-8 flex flex-col justify-center">
                        <p class="gc-label-tactical text-gc-accent">{{ $featured->content_type->label() }}</p>
                        <h3 class="mt-2 font-tactical text-2xl font-semibold text-gc-text">
                            <a href="{{ route('news.show', $featured->slug) }}" class="hover:text-gc-accent transition-colors">
                                {{ $featured->title }}
                            </a>
                        </h3>
                        @if ($featured->excerpt)
                            <p class="mt-3 text-gc-muted leading-relaxed">{{ $featured->excerpt }}</p>
                        @endif
                        <p class="mt-4 text-sm text-gc-muted">
                            @if ($featured->published_at)
                                {{ $featured->published_at->format('M j, Y') }}
                            @endif
                        </p>
                        <a href="{{ route('news.show', $featured->slug) }}" class="mt-4 inline-flex text-gc-accent hover:text-gc-accent-hover font-medium text-sm">
                            Read article &rarr;
                        </a>
                    </div>
                </article>
            </div>
        </section>
    @endif

    <section class="py-10 sm:py-12">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
            <h2 class="gc-label-tactical text-gc-muted mb-6">Recent</h2>

            @if ($articles->isEmpty() && ! $featured)
                <p class="text-gc-muted">No published articles yet. Check back soon.</p>
            @else
                <ul class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($articles as $article)
                        <li>
                            <article class="gc-marketing-card h-full flex flex-col">
                                <p class="gc-label-tactical text-gc-accent/90">{{ $article->content_type->label() }}</p>
                                <h3 class="mt-2 font-tactical text-lg font-semibold text-gc-text">
                                    <a href="{{ route('news.show', $article->slug) }}" class="hover:text-gc-accent transition-colors">
                                        {{ $article->title }}
                                    </a>
                                </h3>
                                @if ($article->excerpt)
                                    <p class="mt-2 text-sm text-gc-muted line-clamp-3 flex-1">{{ $article->excerpt }}</p>
                                @endif
                                <p class="mt-4 text-xs text-gc-muted">
                                    @if ($article->published_at)
                                        {{ $article->published_at->format('M j, Y') }}
                                    @endif
                                </p>
                            </article>
                        </li>
                    @endforeach
                </ul>

                <div class="mt-10">{{ $articles->links() }}</div>
            @endif
        </div>
    </section>
@endsection
