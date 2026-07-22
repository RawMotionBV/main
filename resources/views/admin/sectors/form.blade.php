<x-admin-layout>
    <x-slot name="header">
        @include('admin.partials.page-header', ['title' => $sector->exists ? __('Edit sector') : __('New sector')])
    </x-slot>
    <div class="gc-panel gc-panel-body max-w-xl space-y-4">
        <form method="POST" action="{{ $sector->exists ? route('admin.sectors.update', $sector) : route('admin.sectors.store') }}" class="space-y-4">
            @csrf
            @if ($sector->exists) @method('PUT') @endif
            @include('admin.partials.field', ['label' => __('Name'), 'name' => 'name', 'value' => $sector->name, 'required' => true])
            @include('admin.partials.field', ['label' => __('Slug'), 'name' => 'slug', 'value' => $sector->slug, 'required' => true])
            @include('admin.partials.field', ['label' => __('Description'), 'name' => 'description', 'type' => 'textarea', 'value' => $sector->description, 'required' => true])
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="gc-label-tactical block mb-1">{{ __('Danger') }}</label>
                    <select name="danger_level" class="gc-admin-input w-full">
                        @foreach ($dangerLevels as $level)
                            <option value="{{ $level->value }}" @selected(old('danger_level', $sector->danger_level?->value) === $level->value)>{{ $level->value }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="gc-label-tactical block mb-1">{{ __('Resource focus') }}</label>
                    <select name="resource_focus" class="gc-admin-input w-full">
                        @foreach ($focuses as $focus)
                            <option value="{{ $focus->value }}" @selected(old('resource_focus', $sector->resource_focus?->value) === $focus->value)>{{ $focus->value }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            @include('admin.partials.field', ['label' => __('Min commander level'), 'name' => 'min_commander_level', 'type' => 'number', 'value' => $sector->min_commander_level, 'required' => true])
            <div>
                <label class="gc-label-tactical block mb-1">{{ __('Controlling faction') }}</label>
                <select name="controlling_faction_id" class="gc-admin-input w-full">
                    <option value="">{{ __('None') }}</option>
                    @foreach ($factions as $id => $name)
                        <option value="{{ $id }}" @selected(old('controlling_faction_id', $sector->controlling_faction_id) == $id)>{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            @include('admin.partials.field', ['label' => __('Starting sector'), 'name' => 'is_starting_sector', 'type' => 'checkbox', 'value' => $sector->is_starting_sector])
            @include('admin.partials.field', ['label' => __('Active'), 'name' => 'is_active', 'type' => 'checkbox', 'value' => $sector->is_active])
            <button type="submit" class="gc-admin-btn gc-admin-btn--primary">{{ __('Save') }}</button>
        </form>
    </div>
</x-admin-layout>
