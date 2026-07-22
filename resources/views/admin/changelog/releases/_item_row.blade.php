<div class="changelog-item-row grid gap-3 md:grid-cols-12 items-start border border-gc-border/50 rounded-lg p-3 bg-gc-surface/20">
    <label class="md:col-span-3 space-y-1">
        <span class="gc-label-tactical block text-[10px]">{{ __('Category') }}</span>
        <select name="items[{{ $index }}][category]" class="gc-admin-input w-full text-xs">
            @foreach ($categories as $cat)
                <option value="{{ $cat }}" @selected(($item['category'] ?? 'added') === $cat)>{{ \App\Services\Changelog\ChangelogCatalog::categoryLabel($cat) }}</option>
            @endforeach
        </select>
    </label>
    <label class="md:col-span-2 space-y-1">
        <span class="gc-label-tactical block text-[10px]">{{ __('Sort') }}</span>
        <input type="number" name="items[{{ $index }}][sort_order]" value="{{ $item['sort_order'] ?? $index }}" class="gc-admin-input w-full text-xs" min="0" max="9999">
    </label>
    <label class="md:col-span-7 space-y-1">
        <span class="gc-label-tactical block text-[10px]">{{ __('Description') }}</span>
        <textarea name="items[{{ $index }}][body]" rows="2" class="gc-admin-input w-full text-xs font-mono">{{ $item['body'] ?? '' }}</textarea>
    </label>
</div>
