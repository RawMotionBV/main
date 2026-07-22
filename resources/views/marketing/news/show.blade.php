@extends('layouts.marketing')

@section('title', $article->seoTitle() . ' — ' . config('app.name'))
@section('meta_description', $article->seoDescription() ?? '')
@section('canonical', route('news.show', $article->slug))
@section('og_title', $article->seoTitle())
@section('og_description', $article->seoDescription() ?? '')

@push('head')
    <meta property="og:type" content="article">
    @if ($article->featuredImageUrl())
        <meta property="og:image" content="{{ $article->featuredImageUrl() }}">
    @endif
@endpush

@section('content')
    <article class="py-12 sm:py-16">
        <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
            <p class="text-sm">
                <a href="{{ route('news.index') }}" class="text-gc-accent hover:text-gc-accent-hover">&larr; All news</a>
            </p>

            <header class="mt-6 border-b border-gc-border pb-8">
                <p class="gc-label-tactical text-gc-accent">{{ $article->content_type->label() }}</p>
                <h1 class="mt-2 font-tactical text-3xl sm:text-4xl font-semibold text-gc-text">{{ $article->title }}</h1>
                <div class="mt-4 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-gc-muted">
                    @if ($article->published_at)
                        <time datetime="{{ $article->published_at->toIso8601String() }}">{{ $article->published_at->format('F j, Y') }}</time>
                    @endif
                    @if ($article->author)
                        <span>{{ $article->author->name }}</span>
                    @endif
                    @if ($article->category)
                        <span class="text-gc-secondary">{{ $article->category }}</span>
                    @endif
                </div>
                @if ($article->excerpt)
                    <p class="mt-4 text-lg text-gc-secondary leading-relaxed">{{ $article->excerpt }}</p>
                @endif
            </header>

            @if ($article->featuredImageUrl())
                <figure class="mt-8">
                    <img src="{{ $article->featuredImageUrl() }}" alt="" class="w-full rounded-gc border border-gc-border">
                </figure>
            @endif

            <div class="prose prose-invert max-w-none mt-10 prose-headings:font-tactical prose-headings:text-gc-text prose-p:text-gc-secondary prose-a:text-gc-accent prose-strong:text-gc-text">
                {!! $article->renderedBody() !!}
            </div>
        </div>
    </article>
@endsection
