<x-admin-layout>
    <x-slot name="header">
        @include('admin.partials.page-header', ['title' => $miningAction->exists ? __('Edit mining op') : __('New mining op')])
    </x-slot>
    <div class="gc-panel gc-panel-body max-w-xl">
        <form method="POST" action="{{ $miningAction->exists ? route('admin.mining-actions.update', $miningAction) : route('admin.mining-actions.store') }}" class="space-y-4">
            @csrf
            @if ($miningAction->exists) @method('PUT') @endif
            @include('admin.partials.field', ['label' => __('Key'), 'name' => 'key', 'value' => $miningAction->key, 'required' => true])
            @include('admin.partials.field', ['label' => __('Title'), 'name' => 'title', 'value' => $miningAction->title, 'required' => true])
            @include('admin.partials.field', ['label' => __('Detail'), 'name' => 'detail', 'type' => 'textarea', 'value' => $miningAction->detail, 'required' => true])
            <div class="grid grid-cols-2 gap-4">
                @include('admin.partials.field', ['label' => __('Cooldown (min)'), 'name' => 'cooldown_minutes', 'type' => 'number', 'value' => $miningAction->cooldown_minutes, 'required' => true])
                @include('admin.partials.field', ['label' => __('Build duration (min)'), 'name' => 'build_duration_minutes', 'type' => 'number', 'value' => $miningAction->build_duration_minutes, 'required' => true])
                @include('admin.partials.field', ['label' => __('Research duration (min)'), 'name' => 'research_duration_minutes', 'type' => 'number', 'value' => $miningAction->research_duration_minutes, 'required' => true])
                @include('admin.partials.field', ['label' => __('Upgrade duration (min)'), 'name' => 'upgrade_duration_minutes', 'type' => 'number', 'value' => $miningAction->upgrade_duration_minutes, 'required' => true])
            </div>
            @include('admin.partials.field', ['label' => __('Rewards JSON'), 'name' => 'rewards_json', 'type' => 'textarea', 'value' => json_encode($miningAction->rewards ?? [], JSON_PRETTY_PRINT), 'help' => __('e.g. {"iron":35,"credits":15}')])
            @include('admin.partials.field', ['label' => __('Costs JSON'), 'name' => 'costs_json', 'type' => 'textarea', 'value' => json_encode($miningAction->costs ?? [], JSON_PRETTY_PRINT)])
            @include('admin.partials.field', ['label' => __('Sort order'), 'name' => 'sort_order', 'type' => 'number', 'value' => $miningAction->sort_order, 'required' => true])
            @include('admin.partials.field', ['label' => __('Unlock commander level'), 'name' => 'unlock_commander_level', 'type' => 'number', 'value' => $miningAction->unlock_commander_level ?: 1, 'required' => true])
            @include('admin.partials.field', ['label' => __('Active'), 'name' => 'is_active', 'type' => 'checkbox', 'value' => $miningAction->is_active])
            <button type="submit" class="gc-admin-btn gc-admin-btn--primary">{{ __('Save') }}</button>
        </form>
    </div>
</x-admin-layout>
