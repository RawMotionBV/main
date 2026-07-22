<x-admin-layout>
    <x-slot name="header">@include('admin.partials.page-header', ['title' => $template->exists ? __('Edit ship template') : __('New ship template')])</x-slot>
    <div class="gc-panel gc-panel-body max-w-xl">
        <form method="POST" action="{{ $template->exists ? route('admin.ship-templates.update', $template) : route('admin.ship-templates.store') }}" class="space-y-3">
            @csrf @if($template->exists) @method('PUT') @endif
            @include('admin.partials.field', ['label' => __('Name'), 'name' => 'name', 'value' => $template->name, 'required' => true])
            @include('admin.partials.field', ['label' => __('Ship class'), 'name' => 'ship_class', 'value' => $template->ship_class, 'required' => true])
            @include('admin.partials.field', ['label' => __('Max health'), 'name' => 'max_health', 'type' => 'number', 'value' => $template->max_health, 'required' => true])
            @include('admin.partials.field', ['label' => __('Attack'), 'name' => 'attack', 'type' => 'number', 'value' => $template->attack, 'required' => true])
            @include('admin.partials.field', ['label' => __('Defense'), 'name' => 'defense', 'type' => 'number', 'value' => $template->defense, 'required' => true])
            @include('admin.partials.field', ['label' => __('Speed'), 'name' => 'speed', 'type' => 'number', 'value' => $template->speed, 'required' => true])
            @include('admin.partials.field', ['label' => __('Repair cost'), 'name' => 'repair_cost_credits', 'type' => 'number', 'value' => $template->repair_cost_credits, 'required' => true])
            @include('admin.partials.field', ['label' => __('Build duration (min)'), 'name' => 'build_duration_minutes', 'type' => 'number', 'value' => $template->build_duration_minutes, 'required' => true])
            @include('admin.partials.field', ['label' => __('Research duration (min)'), 'name' => 'research_duration_minutes', 'type' => 'number', 'value' => $template->research_duration_minutes, 'required' => true])
            @include('admin.partials.field', ['label' => __('Active'), 'name' => 'is_active', 'type' => 'checkbox', 'value' => $template->is_active])
            <button class="gc-admin-btn gc-admin-btn--primary">{{ __('Save') }}</button>
        </form>
    </div>
</x-admin-layout>
