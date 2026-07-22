<x-admin-layout>
    <x-slot name="header">
        @include('admin.partials.page-header', [
            'title' => __('Combat & economy balance'),
        ])
    </x-slot>

    <div class="flex flex-wrap gap-2 mb-4">
        <a href="{{ route('admin.balance-settings.simulate') }}" class="gc-admin-btn text-xs">{{ __('Strike simulator') }}</a>
        <a href="{{ route('admin.economy.index') }}" class="gc-admin-btn text-xs">{{ __('Resource economy') }}</a>
        <a href="{{ route('admin.market.index') }}" class="gc-admin-btn text-xs">{{ __('Market rates') }}</a>
    </div>

    <p class="text-sm text-gc-muted mb-4">{{ __('Values apply to new actions immediately. Active battles and resolved strikes keep their launch-time balance snapshot.') }}</p>

    @if (session('status'))
        <p class="gc-flash gc-flash--success mb-4">{{ session('status') }}</p>
    @endif

    <form method="POST" action="{{ route('admin.balance-settings.update') }}" class="space-y-6">
        @csrf
        @method('PUT')
        @foreach ($groups as $group => $settings)
            @if ($settings === [])
                @continue
            @endif
            <section class="gc-panel gc-panel-body">
                <h2 class="gc-section-title">{{ $groupLabels[$group] ?? ucfirst(str_replace('_', ' ', $group)) }}</h2>
                <div class="space-y-4 max-w-2xl">
                    @foreach ($settings as $key => $entry)
                        @php
                            $value = $entry['value'];
                            $meta = $entry['meta'];
                            $type = $meta['type'] ?? 'float';
                            $inputId = 'setting-' . md5($key);
                        @endphp
                        <div>
                            <label class="block font-tactical text-xs uppercase text-gc-secondary mb-1" for="{{ $inputId }}">
                                {{ $meta['label'] ?? $key }}
                            </label>
                            @if ($type === 'boolean')
                                <select id="{{ $inputId }}" name="settings[{{ $key }}]" class="gc-admin-input w-full max-w-xs">
                                    <option value="1" @selected($value)>{{ __('Yes') }}</option>
                                    <option value="0" @selected(! $value)>{{ __('No') }}</option>
                                </select>
                            @elseif ($type === 'string_list' && is_array($value))
                                <input
                                    type="text"
                                    id="{{ $inputId }}"
                                    name="settings[{{ $key }}]"
                                    value="{{ implode(', ', $value) }}"
                                    class="gc-admin-input w-full"
                                >
                                <p class="text-xs text-gc-muted mt-1">{{ __('Comma-separated keys') }}</p>
                            @else
                                <input
                                    type="text"
                                    id="{{ $inputId }}"
                                    name="settings[{{ $key }}]"
                                    value="{{ is_array($value) ? json_encode($value) : $value }}"
                                    class="gc-admin-input w-full font-mono text-sm"
                                >
                                @if ($type === 'json')
                                    <p class="text-xs text-gc-muted mt-1">{{ __('JSON object') }}</p>
                                @endif
                            @endif
                            <p class="text-[10px] text-gc-muted font-mono mt-0.5">{{ $key }}
                                @if (isset($meta['min'], $meta['max']))
                                    · {{ __('Range') }} {{ $meta['min'] }}–{{ $meta['max'] }}
                                @endif
                            </p>
                            @error('settings.'.$key)
                                <p class="text-xs text-gc-danger mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach
        <button type="submit" class="gc-admin-btn gc-admin-btn--primary">{{ __('Save balance settings') }}</button>
    </form>

    @if ($recentRevisions->isNotEmpty())
        <section class="gc-panel gc-panel-body mt-8">
            <h2 class="gc-section-title">{{ __('Recent changes') }}</h2>
            <ul class="space-y-2 text-sm font-mono">
                @foreach ($recentRevisions as $revision)
                    <li class="text-gc-muted">
                        {{ $revision->created_at?->format('Y-m-d H:i') }} UTC
                        · {{ $revision->key }}
                        · v{{ $revision->version }}
                        @if ($revision->changedBy)
                            · {{ $revision->changedBy->name }}
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</x-admin-layout>
