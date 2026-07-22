@php
    use App\Services\Changelog\ChangelogCatalog;
    $items = old('items', $release->exists ? $release->changeItems->map(fn ($i) => [
        'category' => $i->category,
        'body' => $i->body,
        'sort_order' => $i->sort_order,
        'feature_suggestion_id' => $i->feature_suggestion_id,
    ])->values()->all() : [['category' => 'added', 'body' => '', 'sort_order' => 0]]);
    if ($items === []) {
        $items = [['category' => 'added', 'body' => '', 'sort_order' => 0]];
    }
@endphp
<x-admin-layout>
    <x-slot name="header">
        @include('admin.partials.page-header', [
            'title' => $release->exists ? __('Edit release') : __('New release'),
        ])
    </x-slot>

    @if (session('success'))
        <div class="gc-panel gc-panel-body border-l-2 border-gc-positive mb-4 max-w-4xl">
            <p class="text-sm text-gc-positive">{{ session('success') }}</p>
        </div>
    @endif

    <form method="POST"
          action="{{ $release->exists ? route('admin.changelog.releases.update', $release) : route('admin.changelog.releases.store') }}"
          class="gc-panel gc-panel-body max-w-4xl space-y-5 mb-6">
        @csrf
        @if ($release->exists) @method('PUT') @endif

        @if ($errors->any())
            <div class="text-gc-warning text-sm space-y-1">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        @if ($release->exists)
            <p class="text-xs text-gc-muted">
                {{ __('Status') }}:
                <span class="{{ $release->status === 'published' ? 'text-gc-positive' : 'text-gc-warning' }}">{{ ucfirst($release->status) }}</span>
                · {{ __('Slug') }}: <span class="font-mono">{{ $release->slug }}</span>
            </p>
        @endif

        <div class="grid md:grid-cols-2 gap-4">
            <label class="space-y-1">
                <span class="gc-label-tactical block">{{ __('Version label') }}</span>
                <input type="text" name="version_label" value="{{ old('version_label', $release->version_label) }}" class="gc-admin-input w-full" maxlength="64" required placeholder="1.4.0">
            </label>
            <label class="space-y-1">
                <span class="gc-label-tactical block">{{ __('Release date') }}</span>
                <input type="date" name="release_date" value="{{ old('release_date', $release->release_date?->format('Y-m-d') ?? now()->toDateString()) }}" class="gc-admin-input w-full" required>
            </label>
        </div>

        <label class="space-y-1 block">
            <span class="gc-label-tactical block">{{ __('Title') }}</span>
            <input type="text" name="title" value="{{ old('title', $release->title) }}" class="gc-admin-input w-full" maxlength="255" required>
        </label>

        <label class="space-y-1 block">
            <span class="gc-label-tactical block">{{ __('Summary') }}</span>
            <textarea name="summary" rows="2" class="gc-admin-input w-full" maxlength="5000">{{ old('summary', $release->summary) }}</textarea>
        </label>

        <label class="space-y-1 block">
            <span class="gc-label-tactical block">{{ __('Known issues') }}
                <span class="text-gc-muted font-normal">({{ __('one per line, shown on player changelog for latest release') }})</span>
            </span>
            <textarea name="known_issues" rows="3" class="gc-admin-input w-full font-mono text-sm">{{ old('known_issues', $release->known_issues) }}</textarea>
        </label>

        <fieldset class="border border-gc-border rounded-lg p-4 space-y-3">
            <legend class="gc-label-tactical px-1">{{ __('What\'s New modal (optional)') }}</legend>
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="show_in_whats_new" value="1" @checked(old('show_in_whats_new', $release->show_in_whats_new))>
                {{ __('Highlight in player What\'s New modal when published') }}
            </label>
            <label class="space-y-1 block">
                <span class="gc-label-tactical block">{{ __('Modal summary') }}</span>
                <textarea name="whats_new_summary" rows="2" class="gc-admin-input w-full" maxlength="2000">{{ old('whats_new_summary', $release->whats_new_summary) }}</textarea>
            </label>
            <label class="space-y-1 block">
                <span class="gc-label-tactical block">{{ __('Custom highlights JSON') }}</span>
                <textarea name="whats_new_highlights_json" rows="3" class="gc-admin-input w-full font-mono text-xs" placeholder='[{"type":"added","title":"…","body":"…"}]'>{{ old('whats_new_highlights_json', $release->whats_new_highlights ? json_encode($release->whats_new_highlights, JSON_PRETTY_PRINT) : '') }}</textarea>
            </label>
        </fieldset>

        <div>
            <div class="flex items-center justify-between mb-2">
                <h2 class="gc-section-title">{{ __('Change items') }}</h2>
                <button type="button" id="changelog-add-item" class="gc-admin-btn text-xs">{{ __('Add item') }}</button>
            </div>
            <div id="changelog-items" class="space-y-3">
                @foreach ($items as $index => $item)
                    @include('admin.changelog.releases._item_row', ['index' => $index, 'item' => $item, 'categories' => $categories])
                @endforeach
            </div>
        </div>

        <div class="flex flex-wrap gap-3">
            <button type="submit" class="gc-admin-btn gc-admin-btn--primary">{{ __('Save draft') }}</button>
            <a href="{{ route('admin.changelog.releases.index') }}" class="gc-admin-btn">{{ __('Cancel') }}</a>
            @if ($release->exists && $release->status === 'published')
                <a href="{{ route('changelog.show', $release) }}" target="_blank" class="gc-admin-btn text-gc-muted">{{ __('View live ↗') }}</a>
            @endif
        </div>
    </form>

    @if ($release->exists && $release->status === 'draft')
        @can(\App\Support\AdminPermission::CHANGELOG_MANAGE)
            <form method="POST" action="{{ route('admin.changelog.releases.publish', $release) }}"
                  class="gc-panel gc-panel-body max-w-4xl border-l-2 border-gc-positive"
                  onsubmit="return confirm(@js(__('Publish this release to all players? This cannot be undone without editing content.')))">
                @csrf
                <input type="hidden" name="confirm" value="1">
                <h2 class="gc-section-title">{{ __('Publish') }}</h2>
                <p class="text-xs text-gc-muted mt-1 mb-3">{{ __('Makes this release visible on the player changelog and eligible for What\'s New if enabled above.') }}</p>
                <button type="submit" class="gc-admin-btn gc-admin-btn--primary">{{ __('Publish release') }}</button>
            </form>
        @endcan
    @endif

    @if ($release->exists)
        @can(\App\Support\AdminPermission::CHANGELOG_MANAGE)
            <form method="POST" action="{{ route('admin.changelog.releases.destroy', $release) }}" class="mt-6 max-w-4xl"
                  onsubmit="return confirm(@js(__('Delete this release permanently?')))">
                @csrf @method('DELETE')
                <button type="submit" class="gc-admin-btn text-gc-warning text-xs">{{ __('Delete release') }}</button>
            </form>
        @endcan
    @endif

    <template id="changelog-item-template">
        @include('admin.changelog.releases._item_row', ['index' => '__INDEX__', 'item' => ['category' => 'added', 'body' => '', 'sort_order' => 0], 'categories' => $categories])
    </template>

    <script>
        document.getElementById('changelog-add-item')?.addEventListener('click', () => {
            const container = document.getElementById('changelog-items');
            const template = document.getElementById('changelog-item-template');
            if (!container || !template) return;
            const index = container.children.length;
            const html = template.innerHTML.replaceAll('__INDEX__', String(index));
            container.insertAdjacentHTML('beforeend', html);
        });
    </script>
</x-admin-layout>
