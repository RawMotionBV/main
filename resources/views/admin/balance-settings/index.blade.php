<x-admin-layout>
    <x-slot name="header">
        @include('admin.partials.page-header', [
            'title' => __('Combat & economy balance'),
        ])
    </x-slot>

    <p class="text-sm text-gc-muted mb-4">{{ __('Values apply to newly launched battles. Active battles keep their launch snapshot.') }}</p>

    <form method="POST" action="{{ route('admin.balance-settings.update') }}" class="space-y-6">
        @csrf
        @method('PUT')
        @foreach ($groups as $group => $settings)
            @if ($settings === [])
                @continue
            @endif
            <section class="gc-panel gc-panel-body">
                <h2 class="gc-section-title">{{ ucfirst($group) }}</h2>
                <div class="space-y-4 max-w-lg">
                    @foreach ($settings as $key => $value)
                        <div>
                            <label class="block font-tactical text-xs uppercase text-gc-secondary mb-1" for="setting-{{ md5($key) }}">
                                {{ str_replace(['combat.', 'loot.', 'economy.'], '', $key) }}
                            </label>
                            @if ($key === 'loot.enabled_resources' && is_array($value))
                                <input
                                    type="text"
                                    id="setting-{{ md5($key) }}"
                                    name="settings[{{ $key }}]"
                                    value="{{ implode(', ', $value) }}"
                                    class="gc-admin-input w-full"
                                >
                                <p class="text-xs text-gc-muted mt-1">{{ __('Comma-separated resource keys') }}</p>
                            @else
                                <input
                                    type="text"
                                    id="setting-{{ md5($key) }}"
                                    name="settings[{{ $key }}]"
                                    value="{{ is_array($value) ? json_encode($value) : $value }}"
                                    class="gc-admin-input w-full"
                                >
                            @endif
                            <p class="text-[10px] text-gc-muted font-mono mt-0.5">{{ $key }}</p>
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach
        <button type="submit" class="gc-admin-btn gc-admin-btn--primary">{{ __('Save balance settings') }}</button>
    </form>
</x-admin-layout>
