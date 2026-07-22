<x-admin-layout>
    <x-slot name="header">@include('admin.partials.page-header', ['title' => $encounter->exists ? __('Edit encounter') : __('New encounter')])</x-slot>
    <div class="gc-panel gc-panel-body max-w-xl">
        <form method="POST" action="{{ $encounter->exists ? route('admin.encounters.update', $encounter) : route('admin.encounters.store') }}" class="space-y-3">
            @csrf @if($encounter->exists) @method('PUT') @endif
            @include('admin.partials.field', ['label' => __('Title'), 'name' => 'title', 'value' => $encounter->title, 'required' => true])
            @include('admin.partials.field', ['label' => __('Slug'), 'name' => 'slug', 'value' => $encounter->slug, 'required' => true])
            @include('admin.partials.field', ['label' => __('Description'), 'name' => 'description', 'type' => 'textarea', 'value' => $encounter->description, 'required' => true])
            @include('admin.partials.field', ['label' => __('Type'), 'name' => 'encounter_type', 'value' => $encounter->encounter_type, 'required' => true])
            <div>
                <label class="gc-label-tactical block mb-1">{{ __('Danger') }}</label>
                <select name="danger_level" class="gc-admin-input w-full">
                    @foreach ($dangerLevels as $level)
                        <option value="{{ $level->value }}" @selected(old('danger_level', $encounter->danger_level?->value) === $level->value)>{{ $level->value }}</option>
                    @endforeach
                </select>
            </div>
            @include('admin.partials.field', ['label' => __('Enemy power'), 'name' => 'enemy_power_base', 'type' => 'number', 'value' => $encounter->enemy_power_base, 'required' => true])
            @include('admin.partials.field', ['label' => __('Reward credits'), 'name' => 'reward_credits', 'type' => 'number', 'value' => $encounter->reward_credits ?? 0, 'required' => true])
            @include('admin.partials.field', ['label' => __('Reward iron'), 'name' => 'reward_iron', 'type' => 'number', 'value' => $encounter->reward_iron ?? 0, 'required' => true])
            @include('admin.partials.field', ['label' => __('Reward crystal'), 'name' => 'reward_crystal', 'type' => 'number', 'value' => $encounter->reward_crystal ?? 0, 'required' => true])
            @include('admin.partials.field', ['label' => __('Reward gas'), 'name' => 'reward_gas', 'type' => 'number', 'value' => $encounter->reward_gas ?? 0, 'required' => true])
            @include('admin.partials.field', ['label' => __('Penalty credits'), 'name' => 'penalty_credits', 'type' => 'number', 'value' => $encounter->penalty_credits ?? 0, 'required' => true])
            @include('admin.partials.field', ['label' => __('Active'), 'name' => 'is_active', 'type' => 'checkbox', 'value' => $encounter->is_active])
            <button class="gc-admin-btn gc-admin-btn--primary">{{ __('Save') }}</button>
        </form>
    </div>
</x-admin-layout>
