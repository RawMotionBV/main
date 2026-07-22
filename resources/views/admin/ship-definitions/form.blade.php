@php
    $cost = $definition->cost_json ?? [];
    $cost = \App\Support\ResourceMap::normalizeAmounts($cost);
@endphp
<x-admin-layout>
    <x-slot name="header">
        @include('admin.partials.page-header', ['title' => $definition->exists ? __('Edit ship definition') : __('New ship definition')])
    </x-slot>
    <form method="POST" action="{{ $definition->exists ? route('admin.ship-definitions.update', $definition) : route('admin.ship-definitions.store') }}" class="gc-panel gc-panel-body max-w-lg space-y-4">
        @csrf
        @if ($definition->exists) @method('PUT') @endif
        @include('admin.partials.field', ['label' => __('Key'), 'name' => 'key', 'value' => $definition->key, 'required' => true])
        @include('admin.partials.field', ['label' => __('Name'), 'name' => 'name', 'value' => $definition->name, 'required' => true])
        @include('admin.partials.field', ['label' => __('Ship class'), 'name' => 'ship_class', 'value' => $definition->ship_class ?? 'Strike Fighter', 'required' => true])
        @include('admin.partials.field', ['label' => __('Build time (seconds)'), 'name' => 'build_seconds', 'type' => 'number', 'value' => $definition->build_seconds, 'required' => true])
        @foreach (\App\Support\ResourceMap::keys() as $resourceKey)
            @include('admin.partials.field', [
                'label' => __('Cost :resource', ['resource' => \App\Support\ResourceMap::label($resourceKey)]),
                'name' => 'cost_'.$resourceKey,
                'type' => 'number',
                'value' => $cost[$resourceKey] ?? 0,
            ])
        @endforeach
        @include('admin.partials.field', ['label' => __('Max health'), 'name' => 'max_health', 'type' => 'number', 'value' => $definition->max_health ?? 100])
        @include('admin.partials.field', ['label' => __('Attack'), 'name' => 'attack', 'type' => 'number', 'value' => $definition->attack ?? 10])
        @include('admin.partials.field', ['label' => __('Defense'), 'name' => 'defense', 'type' => 'number', 'value' => $definition->defense ?? 10])
        @include('admin.partials.field', ['label' => __('Speed'), 'name' => 'speed', 'type' => 'number', 'value' => $definition->speed ?? 10])
        @include('admin.partials.field', ['label' => __('Repair cost (electricity legacy field)'), 'name' => 'repair_cost_credits', 'type' => 'number', 'value' => $definition->repair_cost_credits ?? 100])
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked($definition->is_active) class="rounded border-gc-border"> {{ __('Active') }}</label>
        <button type="submit" class="gc-admin-btn gc-admin-btn--primary">{{ __('Save') }}</button>
    </form>
</x-admin-layout>
