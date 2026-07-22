@php
    /** @var \App\Models\Mission $mission */
@endphp

<form method="POST" action="{{ $action }}" class="space-y-4 max-w-xl">
    @csrf
    @if ($method ?? false)
        @method($method)
    @endif

    @include('admin.partials.field', ['label' => __('Title'), 'name' => 'title', 'value' => $mission->title, 'required' => true])
    @include('admin.partials.field', ['label' => __('Description'), 'name' => 'description', 'type' => 'textarea', 'value' => $mission->description, 'required' => true])

    <div class="grid grid-cols-2 gap-4">
        @include('admin.partials.field', ['label' => __('Duration (minutes)'), 'name' => 'duration_minutes', 'type' => 'number', 'value' => $mission->duration_minutes, 'required' => true])
        <div>
            <label for="risk_level" class="block font-tactical text-xs uppercase tracking-wide text-gc-secondary mb-1">{{ __('Risk level') }}</label>
            <select id="risk_level" name="risk_level" class="gc-admin-input w-full" required>
                @foreach ($riskLevels as $level)
                    <option value="{{ $level->value }}" @selected(old('risk_level', $mission->risk_level?->value) === $level->value)>{{ $level->value }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="grid grid-cols-2 gap-4">
        @include('admin.partials.field', ['label' => __('Reward credits'), 'name' => 'reward_credits', 'type' => 'number', 'value' => $mission->reward_credits, 'required' => true])
        @include('admin.partials.field', ['label' => __('Reward iron'), 'name' => 'reward_iron', 'type' => 'number', 'value' => $mission->reward_iron, 'required' => true])
        @include('admin.partials.field', ['label' => __('Reward crystal'), 'name' => 'reward_crystal', 'type' => 'number', 'value' => $mission->reward_crystal, 'required' => true])
        @include('admin.partials.field', ['label' => __('Reward gas'), 'name' => 'reward_gas', 'type' => 'number', 'value' => $mission->reward_gas, 'required' => true])
    </div>

    @include('admin.partials.field', ['label' => __('Active'), 'name' => 'is_active', 'type' => 'checkbox', 'value' => $mission->is_active])

    <div class="flex gap-2 pt-2">
        <button type="submit" class="gc-admin-btn gc-admin-btn--primary">{{ $submitLabel }}</button>
        <a href="{{ route('admin.missions.index') }}" class="gc-admin-btn">{{ __('Cancel') }}</a>
    </div>
</form>
