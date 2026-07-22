<x-commander-layout>
    <x-slot name="header">
        <x-commander-page-header
            :title="__('Feature suggestions')"
            :subtitle="__('Vote on ideas from other commanders. The team uses votes to inform prioritization—final roadmap decisions stay with the admins.')"
        />
    </x-slot>

    <div class="gc-page-wrap space-y-6">
        <div class="flex flex-wrap gap-3 justify-between items-center">
            <div class="flex flex-wrap gap-2 text-sm">
                <a href="{{ route('suggestions.index', ['sort' => 'votes']) }}"
                   @class(['gc-admin-btn', 'gc-admin-btn--primary' => $sort === 'votes'])>{{ __('Top voted') }}</a>
                <a href="{{ route('suggestions.index', ['sort' => 'recent']) }}"
                   @class(['gc-admin-btn', 'gc-admin-btn--primary' => $sort === 'recent'])>{{ __('Recent') }}</a>
                <a href="{{ route('suggestions.roadmap') }}" class="gc-admin-btn">{{ __('Roadmap') }}</a>
            </div>
            <a href="{{ route('suggestions.create') }}" class="gc-admin-btn gc-admin-btn--primary">{{ __('Submit idea') }}</a>
        </div>

        @if (session('status'))
            <div class="gc-panel gc-panel-body border-l-2 border-gc-accent">
                <p class="text-sm text-gc-accent">{{ session('status') }}</p>
            </div>
        @endif

        <section class="gc-panel gc-panel-body">
            <div class="space-y-3">
                @forelse ($suggestions as $suggestion)
                    <article class="border border-gc-border rounded p-4 flex flex-wrap gap-4 justify-between items-start">
                        <div class="min-w-0 flex-1">
                            <h2 class="font-tactical text-lg text-gc-accent">
                                <a href="{{ route('suggestions.show', $suggestion) }}" class="hover:underline">{{ $suggestion->title }}</a>
                            </h2>
                            @if ($suggestion->summary)
                                <p class="text-sm text-gc-secondary mt-1">{{ $suggestion->summary }}</p>
                            @endif
                            <p class="text-xs text-gc-muted mt-2">
                                {{ ucfirst(str_replace('_', ' ', $suggestion->category)) }}
                                · {{ ucfirst(str_replace('_', ' ', $suggestion->status)) }}
                                · {{ $suggestion->created_at->format('Y-m-d') }}
                            </p>
                        </div>
                        <div class="text-center shrink-0">
                            <p class="gc-data text-2xl font-tactical">{{ number_format($suggestion->vote_count) }}</p>
                            <p class="text-xs text-gc-muted">{{ __('votes') }}</p>
                        </div>
                    </article>
                @empty
                    <p class="text-center text-gc-muted py-8">{{ __('No public suggestions yet. Be the first to submit an idea.') }}</p>
                @endforelse
            </div>
            <div class="mt-4">{{ $suggestions->links() }}</div>
        </section>
    </div>
</x-commander-layout>
