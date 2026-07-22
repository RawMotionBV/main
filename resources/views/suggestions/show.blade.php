<x-commander-layout>
    <x-slot name="header">
        <x-commander-page-header :title="$suggestion->title" />
    </x-slot>

    <div class="gc-page-wrap space-y-6 max-w-3xl">
        @if (session('status'))
            <div class="gc-panel gc-panel-body border-l-2 border-gc-accent">
                <p class="text-sm text-gc-accent">{{ session('status') }}</p>
            </div>
        @endif

        @if ($suggestion->status === 'declined')
            <div class="gc-panel gc-panel-body border-l-2 border-gc-warning">
                <p class="text-sm font-medium text-gc-warning">{{ __('This suggestion was declined.') }}</p>
                @if ($suggestion->admin_notes)
                    <p class="text-sm text-gc-secondary mt-2">{{ $suggestion->admin_notes }}</p>
                @endif
            </div>
        @endif

        <section class="gc-panel gc-panel-body space-y-4">
            <dl class="grid sm:grid-cols-2 gap-3 text-sm gc-data">
                <div>
                    <dt class="text-gc-muted text-xs">{{ __('Status') }}</dt>
                    <dd>{{ ucfirst(str_replace('_', ' ', $suggestion->status)) }}</dd>
                </div>
                <div>
                    <dt class="text-gc-muted text-xs">{{ __('Category') }}</dt>
                    <dd>{{ ucfirst(str_replace('_', ' ', $suggestion->category)) }}</dd>
                </div>
                <div>
                    <dt class="text-gc-muted text-xs">{{ __('Submitted by') }}</dt>
                    <dd>{{ $suggestion->user?->name ?? __('Unknown') }}</dd>
                </div>
                <div>
                    <dt class="text-gc-muted text-xs">{{ __('Votes') }}</dt>
                    <dd class="gc-data text-lg">{{ number_format($suggestion->vote_count) }}</dd>
                </div>
            </dl>

            @if ($suggestion->summary)
                <p class="text-gc-secondary">{{ $suggestion->summary }}</p>
            @endif

            <div class="prose prose-invert max-w-none text-sm text-gc-secondary whitespace-pre-wrap">{{ $suggestion->description }}</div>

            <div class="flex flex-wrap gap-3 pt-2">
                @if ($canVote)
                    @if ($hasVoted)
                        <form method="POST" action="{{ route('suggestions.unvote', $suggestion) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="gc-admin-btn">{{ __('Remove vote') }}</button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('suggestions.vote', $suggestion) }}">
                            @csrf
                            <button type="submit" class="gc-admin-btn gc-admin-btn--primary">{{ __('Vote for this idea') }}</button>
                        </form>
                    @endif
                @else
                    <p class="text-sm text-gc-muted">{{ __('Voting is closed for this suggestion.') }}</p>
                @endif
                <a href="{{ route('suggestions.index') }}" class="gc-admin-btn">{{ __('All suggestions') }}</a>
                <a href="{{ route('suggestions.roadmap') }}" class="gc-admin-btn">{{ __('Roadmap') }}</a>
            </div>
            <x-input-error :messages="$errors->get('vote')" class="mt-1" />
        </section>
    </div>
</x-commander-layout>
