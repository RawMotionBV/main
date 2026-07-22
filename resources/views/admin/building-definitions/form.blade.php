<x-admin-layout>
    <x-slot name="header">
        @include('admin.partials.page-header', ['title' => $definition->exists ? __('Edit building') : __('New building')])
    </x-slot>
    <div class="gc-panel gc-panel-body max-w-2xl">
        <form method="POST" action="{{ $definition->exists ? route('admin.building-definitions.update', $definition) : route('admin.building-definitions.store') }}" class="space-y-4">
            @csrf
            @if ($definition->exists) @method('PUT') @endif
            @include('admin.partials.field', ['label' => __('Key'), 'name' => 'key', 'value' => $definition->key, 'required' => true])
            @include('admin.partials.field', ['label' => __('Name'), 'name' => 'name', 'value' => $definition->name, 'required' => true])
            @include('admin.partials.field', ['label' => __('Description'), 'name' => 'description', 'type' => 'textarea', 'value' => $definition->description])
            @include('admin.partials.field', ['label' => __('Max level'), 'name' => 'max_level', 'type' => 'number', 'value' => $definition->max_level, 'required' => true])
            @include('admin.partials.field', ['label' => __('Sort order'), 'name' => 'sort_order', 'type' => 'number', 'value' => $definition->sort_order, 'required' => true])
            @include('admin.partials.field', ['label' => __('Cost JSON'), 'name' => 'cost_json', 'type' => 'textarea', 'value' => json_encode($definition->cost_json ?? [], JSON_PRETTY_PRINT), 'help' => __('Per-level costs using canonical keys: iron, iridium, uranium, sulfur, gas, electricity. Example: {"levels":{"1":{"iron":100,"electricity":40}}}')])
            @include('admin.partials.field', ['label' => __('Build seconds JSON'), 'name' => 'build_seconds', 'type' => 'textarea', 'value' => json_encode($definition->build_seconds ?? [], JSON_PRETTY_PRINT)])
            @include('admin.partials.field', ['label' => __('Prerequisites JSON'), 'name' => 'prerequisites_json', 'type' => 'textarea', 'value' => json_encode($definition->prerequisites ?? [], JSON_PRETTY_PRINT)])
            @include('admin.partials.field', ['label' => __('Effects JSON'), 'name' => 'effects_json', 'type' => 'textarea', 'value' => json_encode($definition->effects_json ?? [], JSON_PRETTY_PRINT), 'help' => __('Array rows like [{"effect_type":"production","resource_key":"iron","flat":20,"percent":10}]. Storage: {"effect_type":"storage","resource_key":"*","flat":500} (use * for all six resources; flat × level is added to each cap).')])
            @include('admin.partials.field', ['label' => __('Active'), 'name' => 'is_active', 'type' => 'checkbox', 'value' => $definition->is_active])
            <button type="submit" class="gc-admin-btn gc-admin-btn--primary">{{ __('Save') }}</button>
        </form>
    </div>
</x-admin-layout>
