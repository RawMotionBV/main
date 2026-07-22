<x-admin-layout>
    <x-slot name="header">
        @include('admin.partials.page-header', ['title' => $faction->exists ? __('Edit faction') : __('New faction')])
    </x-slot>
    <div class="gc-panel gc-panel-body max-w-xl">
        <form method="POST" action="{{ $faction->exists ? route('admin.factions.update', $faction) : route('admin.factions.store') }}" class="space-y-4">
            @csrf
            @if ($faction->exists) @method('PUT') @endif
            @include('admin.partials.field', ['label' => __('Name'), 'name' => 'name', 'value' => $faction->name, 'required' => true])
            @include('admin.partials.field', ['label' => __('Slug'), 'name' => 'slug', 'value' => $faction->slug, 'required' => true])
            @include('admin.partials.field', ['label' => __('Description'), 'name' => 'description', 'type' => 'textarea', 'value' => $faction->description, 'required' => true])
            @include('admin.partials.field', ['label' => __('Doctrine'), 'name' => 'doctrine', 'value' => $faction->doctrine, 'required' => true])
            <div>
                <label class="block font-tactical text-xs uppercase text-gc-secondary mb-1">{{ __('Home sector') }}</label>
                <select name="home_sector_id" class="gc-admin-input w-full">
                    <option value="">{{ __('None') }}</option>
                    @foreach ($sectors as $id => $name)
                        <option value="{{ $id }}" @selected(old('home_sector_id', $faction->home_sector_id) == $id)>{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            @include('admin.partials.field', ['label' => __('Playable faction'), 'name' => 'is_playable', 'type' => 'checkbox', 'value' => $faction->is_playable])
            @include('admin.partials.field', ['label' => __('Active'), 'name' => 'is_active', 'type' => 'checkbox', 'value' => $faction->is_active])
            <button type="submit" class="gc-admin-btn gc-admin-btn--primary">{{ __('Save') }}</button>
        </form>
    </div>
</x-admin-layout>
