<x-commander-layout>
    <x-slot name="header">
        <x-commander-page-header
            :title="__('Public roadmap')"
            :subtitle="__('Planned, in-progress, and shipped work. Status reflects our current intent—timelines may shift as balance and live ops require.')"
        />
    </x-slot>

    <div class="gc-page-wrap space-y-8">
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('suggestions.index') }}" class="gc-admin-btn">{{ __('Browse & vote') }}</a>
            <a href="{{ route('suggestions.create') }}" class="gc-admin-btn gc-admin-btn--primary">{{ __('Submit idea') }}</a>
        </div>

        @foreach ($statuses as $status)
            <section class="gc-panel gc-panel-body">
                <h2 class="gc-section-title">{{ ucfirst(str_replace('_', ' ', $status)) }}</h2>
                <div class="space-y-3 mt-4">
                    @forelse ($grouped[$status] as $item)
                        <article class="border border-gc-border rounded p-4 flex flex-wrap justify-between gap-3">
                            <div>
                                <h3 class="font-tactical text-gc-accent">
                                    <a href="{{ route('suggestions.show', $item) }}" class="hover:underline">{{ $item->title }}</a>
                                </h3>
                                @if ($item->summary)
                                    <p class="text-sm text-gc-secondary mt-1">{{ $item->summary }}</p>
                                @endif
                                <p class="text-xs text-gc-muted mt-2">{{ ucfirst(str_replace('_', ' ', $item->category)) }}</p>
                            </div>
                            <div class="text-right text-sm gc-data">
                                <span>{{ number_format($item->vote_count) }} {{ __('votes') }}</span>
                            </div>
                        </article>
                    @empty
                        <p class="text-sm text-gc-muted">{{ __('Nothing in this column yet.') }}</p>
                    @endforelse
                </div>
            </section>
        @endforeach
    </div>
</x-commander-layout>
