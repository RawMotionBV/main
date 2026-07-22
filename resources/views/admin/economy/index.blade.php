<x-admin-layout>
    <x-slot name="header">
        @include('admin.partials.page-header', ['title' => __('Resource economy')])
    </x-slot>

    <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_20rem]">
        <form method="POST" action="{{ route('admin.economy.update') }}" class="gc-panel gc-panel-body space-y-5">
            @csrf
            @method('PUT')

            <div>
                <h2 class="gc-section-title">{{ __('Passive production') }}</h2>
                <p class="text-xs text-gc-muted mb-3">{{ __('Base values apply per assigned planet before building bonuses are added.') }}</p>
                <div class="overflow-x-auto">
                    <table class="gc-admin-table">
                        <thead>
                            <tr>
                                <th>{{ __('Resource') }}</th>
                                <th>{{ __('Base rate / hour') }}</th>
                                <th>{{ __('Base storage cap') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($resourceKeys as $resourceKey)
                                <tr>
                                    <td>{{ __($labels[$resourceKey]) }}</td>
                                    <td>
                                        <input
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            name="rates[{{ $resourceKey }}]"
                                            value="{{ old('rates.'.$resourceKey, $rates[$resourceKey]) }}"
                                            class="gc-admin-input w-full"
                                        >
                                    </td>
                                    <td>
                                        <input
                                            type="number"
                                            min="0"
                                            name="caps[{{ $resourceKey }}]"
                                            value="{{ old('caps.'.$resourceKey, $caps[$resourceKey]) }}"
                                            class="gc-admin-input w-full"
                                        >
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <button type="submit" class="gc-admin-btn gc-admin-btn--primary">{{ __('Save economy settings') }}</button>
        </form>

        <aside class="space-y-4">
            <section class="gc-panel gc-panel-body">
                <h2 class="gc-section-title">{{ __('Effect schema') }}</h2>
                <p class="text-xs text-gc-muted leading-relaxed">
                    {{ __('Building effects use JSON rows like {"effect_type":"production","resource_key":"iron","flat":20,"percent":10}. Storage rows use effect_type=storage. Other types are stored for later systems but ignored in v1 production math.') }}
                </p>
            </section>

            @can(\App\Support\AdminPermission::BUILDINGS_MANAGE)
                <section class="gc-panel gc-panel-body">
                    <h2 class="gc-section-title">{{ __('Buildings') }}</h2>
                    <p class="text-xs text-gc-muted mb-3">{{ __('Edit building definitions and their effects JSON.') }}</p>
                    <a href="{{ route('admin.building-definitions.index') }}" class="gc-admin-btn">{{ __('Open building definitions') }}</a>
                </section>
            @endcan
        </aside>
    </div>
</x-admin-layout>
