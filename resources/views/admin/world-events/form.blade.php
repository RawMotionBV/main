<x-admin-layout>
    <x-slot name="header">@include('admin.partials.page-header', ['title' => $worldEvent->exists ? __('Edit world event') : __('New world event')])</x-slot>
    <div class="gc-panel gc-panel-body max-w-xl">
        <form method="POST" action="{{ $worldEvent->exists ? route('admin.world-events.update', $worldEvent) : route('admin.world-events.store') }}" class="space-y-3">
            @csrf @if($worldEvent->exists) @method('PUT') @endif
            @include('admin.partials.field', ['label' => __('Slug'), 'name' => 'slug', 'value' => $worldEvent->slug, 'required' => true])
            @include('admin.partials.field', ['label' => __('Title'), 'name' => 'title', 'value' => $worldEvent->title, 'required' => true])
            @include('admin.partials.field', ['label' => __('Description'), 'name' => 'description', 'type' => 'textarea', 'value' => $worldEvent->description, 'required' => true])
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="gc-label-tactical block mb-1">{{ __('Type') }}</label>
                    <select name="event_type" class="gc-admin-input w-full">
                        @foreach ($types as $type)
                            <option value="{{ $type->value }}" @selected(old('event_type', $worldEvent->event_type?->value) === $type->value)>{{ $type->value }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="gc-label-tactical block mb-1">{{ __('Scope') }}</label>
                    <select name="scope" class="gc-admin-input w-full">
                        @foreach ($scopes as $scope)
                            <option value="{{ $scope->value }}" @selected(old('scope', $worldEvent->scope?->value) === $scope->value)>{{ $scope->value }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            @include('admin.partials.field', ['label' => __('Duration (hours)'), 'name' => 'duration_hours', 'type' => 'number', 'value' => $worldEvent->duration_hours, 'required' => true])
            @include('admin.partials.field', ['label' => __('Weight'), 'name' => 'weight', 'type' => 'number', 'value' => $worldEvent->weight, 'required' => true])
            @include('admin.partials.field', ['label' => __('Effect JSON'), 'name' => 'effect_json', 'type' => 'textarea', 'value' => json_encode($worldEvent->effect ?? [], JSON_PRETTY_PRINT)])
            @include('admin.partials.field', ['label' => __('Choices JSON'), 'name' => 'choices_json', 'type' => 'textarea', 'value' => json_encode($worldEvent->choices ?? [], JSON_PRETTY_PRINT)])
            @include('admin.partials.field', ['label' => __('Requires choice'), 'name' => 'requires_choice', 'type' => 'checkbox', 'value' => $worldEvent->requires_choice])
            @include('admin.partials.field', ['label' => __('Active'), 'name' => 'is_active', 'type' => 'checkbox', 'value' => $worldEvent->is_active])
            <button class="gc-admin-btn gc-admin-btn--primary">{{ __('Save') }}</button>
        </form>
    </div>
</x-admin-layout>
