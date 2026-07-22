<x-admin-layout>
    <x-slot name="header">
        @include('admin.partials.page-header', ['title' => $category->exists ? __('Edit category') : __('New category')])
    </x-slot>
    <form method="POST" action="{{ $category->exists ? route('admin.research-categories.update', $category) : route('admin.research-categories.store') }}" class="gc-panel gc-panel-body max-w-lg space-y-4">
        @csrf
        @if ($category->exists) @method('PUT') @endif
        @include('admin.partials.field', ['label' => __('Key'), 'name' => 'key', 'value' => $category->key, 'required' => true])
        @include('admin.partials.field', ['label' => __('Name'), 'name' => 'name', 'value' => $category->name, 'required' => true])
        @include('admin.partials.field', ['label' => __('Description'), 'name' => 'description', 'value' => $category->description, 'type' => 'textarea'])
        @include('admin.partials.field', ['label' => __('Sort order'), 'name' => 'sort_order', 'type' => 'number', 'value' => $category->sort_order ?? 0])
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked($category->is_active) class="rounded border-gc-border"> {{ __('Active') }}</label>
        <button type="submit" class="gc-admin-btn gc-admin-btn--primary">{{ __('Save') }}</button>
    </form>
</x-admin-layout>
