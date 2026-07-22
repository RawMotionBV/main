<x-admin-layout>
    <x-slot name="header">
        @include('admin.partials.page-header', ['title' => __('Changelog / patch notes')])
    </x-slot>

    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <p class="text-xs text-gc-muted max-w-2xl">
            {{ __('Draft and publish structured release notes. Published releases appear in the player changelog and can power What\'s New highlights.') }}
        </p>
        @can(\App\Support\AdminPermission::CHANGELOG_MANAGE)
            <a href="{{ route('admin.changelog.releases.create') }}" class="gc-admin-btn gc-admin-btn--primary text-xs">{{ __('New release') }}</a>
        @endcan
    </div>

    @if (session('success'))
        <div class="gc-panel gc-panel-body border-l-2 border-gc-positive mb-4">
            <p class="text-sm text-gc-positive">{{ session('success') }}</p>
        </div>
    @endif

    <form method="GET" action="{{ route('admin.changelog.releases.index') }}" class="gc-panel gc-panel-body mb-5 flex flex-wrap gap-4 items-end text-sm">
        <label class="space-y-1">
            <span class="gc-label-tactical block">{{ __('Status') }}</span>
            <select name="status" class="gc-admin-input">
                <option value="">{{ __('All') }}</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status }}" @selected($filters['status'] === $status)>{{ ucfirst($status) }}</option>
                @endforeach
            </select>
        </label>
        <label class="space-y-1 flex-1 min-w-[12rem]">
            <span class="gc-label-tactical block">{{ __('Search') }}</span>
            <input type="search" name="q" value="{{ $filters['q'] }}" class="gc-admin-input w-full" placeholder="{{ __('Title or version…') }}">
        </label>
        <button type="submit" class="gc-admin-btn gc-admin-btn--primary">{{ __('Filter') }}</button>
        @if ($filters['status'] !== '' || $filters['q'] !== '')
            <a href="{{ route('admin.changelog.releases.index') }}" class="gc-admin-btn">{{ __('Clear') }}</a>
        @endif
    </form>

    <section class="gc-panel gc-panel-body overflow-x-auto">
        <table class="gc-admin-table text-sm">
            <thead>
                <tr>
                    <th>{{ __('Version') }}</th>
                    <th>{{ __('Title') }}</th>
                    <th>{{ __('Release date') }}</th>
                    <th>{{ __('Status') }}</th>
                    <th>{{ __('Items') }}</th>
                    <th>{{ __('Published') }}</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($releases as $release)
                    <tr>
                        <td class="gc-data font-mono text-xs">{{ $release->version_label }}</td>
                        <td>
                            {{ $release->title }}
                            @if ($release->status === 'published')
                                <a href="{{ route('changelog.show', $release) }}" target="_blank" class="text-xs text-gc-muted hover:text-gc-accent ml-2" title="{{ __('View live') }}">↗</a>
                            @endif
                        </td>
                        <td>{{ $release->release_date?->format('Y-m-d') }}</td>
                        <td>
                            <span class="text-xs {{ $release->status === 'published' ? 'text-gc-positive' : 'text-gc-muted' }}">{{ ucfirst($release->status) }}</span>
                        </td>
                        <td class="gc-data">{{ $release->change_items_count }}</td>
                        <td>{{ $release->published_at?->format('Y-m-d H:i') ?? '—' }}</td>
                        <td class="text-right">
                            <a href="{{ route('admin.changelog.releases.edit', $release) }}" class="text-gc-accent hover:underline text-xs">{{ __('Edit') }}</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-gc-muted py-6">{{ __('No releases yet.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="mt-4">{{ $releases->links() }}</div>
    </section>
</x-admin-layout>
