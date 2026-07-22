<x-admin-layout>
    <x-slot name="header">
        @include('admin.partials.page-header', [
            'title' => $category->exists ? __('Edit category') : __('New category'),
        ])
    </x-slot>

    <form method="POST"
          action="{{ $category->exists ? route('admin.help.categories.update', $category) : route('admin.help.categories.store') }}"
          class="gc-panel gc-panel-body max-w-2xl space-y-5">
        @csrf
        @if ($category->exists) @method('PUT') @endif

        @if ($errors->any())
            <div class="text-gc-warning text-sm space-y-1">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <div class="grid md:grid-cols-2 gap-4">
            <label class="space-y-1 col-span-2">
                <span class="gc-label-tactical block">{{ __('Name') }}</span>
                <input type="text" name="name" value="{{ old('name', $category->name) }}"
                       class="gc-admin-input w-full" maxlength="120" required>
            </label>

            <label class="space-y-1">
                <span class="gc-label-tactical block">{{ __('Icon (emoji or symbol)') }}</span>
                <input type="text" name="icon" value="{{ old('icon', $category->icon ?? '◈') }}"
                       class="gc-admin-input w-full" maxlength="8">
            </label>

            <label class="space-y-1">
                <span class="gc-label-tactical block">{{ __('Sort order') }}</span>
                <input type="number" name="sort_order" value="{{ old('sort_order', $category->sort_order ?? 0) }}"
                       class="gc-admin-input w-full" min="0" max="9999">
            </label>
        </div>

        <label class="space-y-1 block">
            <span class="gc-label-tactical block">{{ __('Description') }}</span>
            <textarea name="description" rows="3" class="gc-admin-input w-full" maxlength="500">{{ old('description', $category->description) }}</textarea>
        </label>

        <label class="flex items-center gap-2 cursor-pointer">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $category->is_active ?? true))>
            <span class="text-sm text-gc-text">{{ __('Active (visible to players)') }}</span>
        </label>

        <div class="flex gap-3">
            <button type="submit" class="gc-admin-btn gc-admin-btn--primary">{{ __('Save') }}</button>
            <a href="{{ route('admin.help.categories.index') }}" class="gc-admin-btn">{{ __('Cancel') }}</a>
        </div>
    </form>
</x-admin-layout>
