<x-admin-layout>
    <x-slot name="header">
        @include('admin.partials.page-header', ['title' => __('Feature suggestions')])
    </x-slot>

    <p class="text-xs text-gc-muted mb-4 max-w-3xl">
        {{ __('Player-submitted ideas with vote counts. Use status and visibility to set public expectations; merge duplicates into a canonical suggestion.') }}
    </p>

    <form method="GET" action="{{ route('admin.suggestions.index') }}" class="gc-panel gc-panel-body mb-6 flex flex-wrap gap-4 items-end text-sm">
        <label class="space-y-1">
            <span class="gc-label-tactical block">{{ __('Status') }}</span>
            <select name="status" class="gc-admin-input">
                <option value="">{{ __('All') }}</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status }}" @selected($filters['status'] === $status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>
                @endforeach
            </select>
        </label>
        <label class="space-y-1">
            <span class="gc-label-tactical block">{{ __('Category') }}</span>
            <select name="category" class="gc-admin-input">
                <option value="">{{ __('All') }}</option>
                @foreach ($categories as $category)
                    <option value="{{ $category }}" @selected($filters['category'] === $category)>{{ ucfirst(str_replace('_', ' ', $category)) }}</option>
                @endforeach
            </select>
        </label>
        <label class="space-y-1">
            <span class="gc-label-tactical block">{{ __('Visibility') }}</span>
            <select name="visibility" class="gc-admin-input">
                <option value="">{{ __('All') }}</option>
                @foreach ($visibilities as $visibility)
                    <option value="{{ $visibility }}" @selected($filters['visibility'] === $visibility)>{{ ucfirst($visibility) }}</option>
                @endforeach
            </select>
        </label>
        <label class="space-y-1">
            <span class="gc-label-tactical block">{{ __('Sort') }}</span>
            <select name="sort" class="gc-admin-input">
                <option value="votes" @selected($filters['sort'] === 'votes')>{{ __('Votes') }}</option>
                <option value="recent" @selected($filters['sort'] === 'recent')>{{ __('Recent') }}</option>
            </select>
        </label>
        <button type="submit" class="gc-admin-btn gc-admin-btn--primary">{{ __('Apply filters') }}</button>
    </form>

    <section class="gc-panel gc-panel-body overflow-x-auto">
        <table class="gc-admin-table text-sm">
            <thead>
                <tr>
                    <th>#</th>
                    <th>{{ __('Title') }}</th>
                    <th>{{ __('Votes') }}</th>
                    <th>{{ __('Status') }}</th>
                    <th>{{ __('Category') }}</th>
                    <th>{{ __('Player') }}</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($suggestions as $suggestion)
                    <tr>
                        <td class="gc-data">{{ $suggestion->id }}</td>
                        <td>{{ $suggestion->title }}</td>
                        <td class="gc-data">{{ $suggestion->vote_count }}</td>
                        <td>{{ ucfirst(str_replace('_', ' ', $suggestion->status)) }}</td>
                        <td>{{ ucfirst(str_replace('_', ' ', $suggestion->category)) }}</td>
                        <td>{{ $suggestion->user?->name ?? '—' }}</td>
                        <td><a href="{{ route('admin.suggestions.show', $suggestion) }}" class="text-gc-accent hover:underline">{{ __('Manage') }}</a></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-gc-muted py-6">{{ __('No suggestions match these filters.') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        <div class="mt-4">{{ $suggestions->links() }}</div>
    </section>
</x-admin-layout>
