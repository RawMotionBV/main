<x-admin-layout>
    <x-slot name="header">
        @include('admin.partials.page-header', [
            'title' => __('Global settings'),
        ])
    </x-slot>
    <div class="mb-3 flex justify-end">
        <x-admin.import-export-link module="game-settings" />
    </div>
    <form method="POST" action="{{ route('admin.game-settings.update') }}" class="space-y-6">
        @csrf
        @method('PUT')
        @foreach ($settings as $group => $items)
            <section class="gc-panel gc-panel-body">
                <h2 class="gc-section-title">{{ ucfirst(str_replace('_', ' ', $group)) }}</h2>
                <div class="space-y-4 max-w-lg">
                    @foreach ($items as $setting)
                        @php $val = $setting->value['v'] ?? ''; @endphp
                        <div>
                            <label class="block font-tactical text-xs uppercase text-gc-secondary mb-1" for="setting-{{ $setting->id }}">{{ $setting->label }}</label>
                            @if ($setting->value_type === 'boolean')
                                <input type="hidden" name="values[{{ $setting->id }}]" value="0">
                                <input type="checkbox" id="setting-{{ $setting->id }}" name="values[{{ $setting->id }}]" value="1" @checked($val) class="rounded border-gc-border">
                            @else
                                <input type="number" id="setting-{{ $setting->id }}" name="values[{{ $setting->id }}]" value="{{ $val }}" class="gc-admin-input w-full">
                            @endif
                            @if ($setting->description)
                                <p class="text-xs text-gc-muted mt-1">{{ $setting->description }}</p>
                            @endif
                            <p class="text-[10px] text-gc-muted font-mono mt-0.5">{{ $setting->key }}</p>
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach
        <button type="submit" class="gc-admin-btn gc-admin-btn--primary">{{ __('Save all settings') }}</button>
    </form>
</x-admin-layout>
