@php
    $cost = $definition->cost_json ?? [];
    $selectedPrerequisites = old('prerequisite_research_ids', $definition->prerequisiteIds());
    $effectJson = old('effect_json', $definition->effect_json ? json_encode($definition->effect_json, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : '');
@endphp
<x-admin-layout>
    <x-slot name="header">
        @include('admin.partials.page-header', ['title' => $definition->exists ? __('Edit research') : __('New research')])
    </x-slot>
    <form method="POST" action="{{ $definition->exists ? route('admin.research-definitions.update', $definition) : route('admin.research-definitions.store') }}" class="gc-panel gc-panel-body max-w-2xl space-y-4">
        @csrf
        @if ($definition->exists) @method('PUT') @endif
        @include('admin.partials.field', ['label' => __('Key'), 'name' => 'key', 'value' => $definition->key, 'required' => true])
        @include('admin.partials.field', ['label' => __('Title'), 'name' => 'title', 'value' => $definition->title, 'required' => true])
        @include('admin.partials.field', ['label' => __('Description'), 'name' => 'description', 'value' => $definition->description, 'type' => 'textarea'])
        <div>
            <label class="block text-sm text-gc-muted mb-1">{{ __('Category') }}</label>
            <select name="research_category_id" class="gc-admin-input w-full">
                <option value="">{{ __('— Uncategorized —') }}</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat['id'] }}" @selected((int) old('research_category_id', $definition->research_category_id) === $cat['id'])>{{ $cat['name'] }}</option>
                @endforeach
            </select>
        </div>
        @include('admin.partials.field', ['label' => __('Research time (seconds)'), 'name' => 'build_seconds', 'type' => 'number', 'value' => $definition->build_seconds, 'required' => true])
        @include('admin.partials.field', ['label' => __('Sort order'), 'name' => 'sort_order', 'type' => 'number', 'value' => $definition->sort_order ?? 0])
        <fieldset class="space-y-2 border border-gc-border rounded-lg p-3">
            <legend class="text-sm font-medium px-1">{{ __('Resource costs') }}</legend>
            @foreach (\App\Support\ResourceMap::keys() as $resourceKey)
                @include('admin.partials.field', [
                    'label' => __('Cost :resource', ['resource' => \App\Support\ResourceMap::label($resourceKey)]),
                    'name' => 'cost_'.$resourceKey,
                    'type' => 'number',
                    'value' => old('cost_'.$resourceKey, $cost[$resourceKey] ?? 0),
                ])
            @endforeach
        </fieldset>
        <div>
            <label class="block text-sm text-gc-muted mb-1">{{ __('Prerequisite researches') }}</label>
            <p class="text-xs text-gc-muted mb-2">{{ __('Player must complete all selected researches before starting this one. Follow-up tiers link here (e.g. Advanced Miner Iridium requires Miner Iridium).') }}</p>
            <select name="prerequisite_research_ids[]" multiple class="gc-admin-input w-full min-h-[8rem]">
                @foreach ($allResearches as $opt)
                    <option value="{{ $opt['id'] }}" @selected(in_array($opt['id'], $selectedPrerequisites, false))>{{ $opt['title'] }} ({{ $opt['key'] }})</option>
                @endforeach
            </select>
        </div>
        @include('admin.partials.field', [
            'label' => __('Effect JSON'),
            'name' => 'effect_json',
            'type' => 'textarea',
            'value' => $effectJson,
            'help' => __('Optional. Example: {"type":"log","message":"..."} — future types can unlock buildings, mines, ships.'),
        ])
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked($definition->is_active) class="rounded border-gc-border"> {{ __('Active') }}</label>
        <button type="submit" class="gc-admin-btn gc-admin-btn--primary">{{ __('Save') }}</button>
    </form>
</x-admin-layout>
