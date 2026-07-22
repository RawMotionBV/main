<x-admin-layout>
    <x-slot name="header">
        @include('admin.partials.page-header', ['title' => $round->exists ? __('Edit round') : __('New round')])
    </x-slot>
    <div class="gc-panel gc-panel-body max-w-xl">
        <form method="POST" action="{{ $round->exists ? route('admin.game-rounds.update', $round) : route('admin.game-rounds.store') }}" class="space-y-4">
            @csrf
            @if ($round->exists) @method('PUT') @endif
            @include('admin.partials.field', ['label' => __('Name'), 'name' => 'name', 'value' => $round->name, 'required' => true])
            @include('admin.partials.field', ['label' => __('Start at'), 'name' => 'start_at', 'type' => 'datetime-local', 'value' => old('start_at', $round->start_at?->format('Y-m-d\TH:i')), 'required' => true])
            @include('admin.partials.field', ['label' => __('Duration (weeks)'), 'name' => 'duration_weeks', 'type' => 'number', 'value' => $round->duration_weeks ?: 4, 'required' => true, 'help' => __('Default season length is 4 weeks.')])
            <div>
                <label class="gc-label-tactical block mb-1">{{ __('Status') }}</label>
                <select name="status" class="gc-admin-input w-full">
                    @foreach (\App\Enums\GameRoundStatus::cases() as $status)
                        <option value="{{ $status->value }}" @selected(old('status', $round->status) === $status->value)>{{ $status->value }}</option>
                    @endforeach
                </select>
            </div>
            @include('admin.partials.field', ['label' => __('Active round'), 'name' => 'is_active', 'type' => 'checkbox', 'value' => $round->is_active])
            @include('admin.partials.field', ['label' => __('Notes'), 'name' => 'notes', 'type' => 'textarea', 'value' => $round->notes])
            <button type="submit" class="gc-admin-btn gc-admin-btn--primary">{{ __('Save') }}</button>
        </form>
    </div>
</x-admin-layout>
