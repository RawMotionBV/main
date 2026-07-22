<x-commander-layout>
    <x-slot name="header">
        <header class="border-b border-gc-border/80">
            <div class="gc-page-wrap py-4 lg:py-6">
                <p class="gc-label-tactical mb-1">{{ __('Trade uplink') }}</p>
                <h1 class="gc-heading-page">{{ __('Resource market') }}</h1>
                <p class="font-sans text-sm text-gc-secondary mt-2">
                    {{ __('Exchange resources against system-managed rates with the current market spread already applied.') }}
                </p>
            </div>
        </header>
    </x-slot>

    <div class="gc-page-wrap py-6 space-y-6">
        <section class="gc-panel gc-panel-body">
            <h2 class="gc-section-title mb-3">{{ __('Resource balances') }}</h2>
            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                @foreach (\App\Support\ResourceMap::keys() as $resourceKey)
                    <div class="gc-stat-card">
                        <div class="flex items-center justify-between text-gc-muted gc-resource-meter__label">
                            <span>{{ __(\App\Support\ResourceMap::label($resourceKey)) }}</span>
                            <span class="font-mono text-[10px]">{{ __('Cap :cap', ['cap' => number_format($storageCaps[$resourceKey] ?? 0)]) }}</span>
                        </div>
                        <p class="gc-stat-value mt-2">{{ number_format($playerResource->{$resourceKey} ?? 0) }}</p>
                    </div>
                @endforeach
            </div>
        </section>

        <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_24rem]">
            <section class="gc-panel gc-panel-body">
                <h2 class="gc-section-title mb-3">{{ __('Trade console') }}</h2>

                <form method="GET" action="{{ route('market.index') }}" class="grid gap-4 md:grid-cols-3">
                    <div>
                        <label class="block font-tactical text-xs uppercase text-gc-secondary mb-1" for="sold_resource">{{ __('Sell resource') }}</label>
                        <select id="sold_resource" name="sold_resource" class="gc-admin-input w-full">
                            @foreach ($resources as $resource)
                                <option value="{{ $resource }}" @selected(request('sold_resource', old('sold_resource')) === $resource)>{{ $resourceLabels[$resource] }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block font-tactical text-xs uppercase text-gc-secondary mb-1" for="sold_amount">{{ __('Amount') }}</label>
                        <input id="sold_amount" type="number" min="1" name="sold_amount" value="{{ request('sold_amount', old('sold_amount', 1)) }}" class="gc-admin-input w-full">
                    </div>

                    <div>
                        <label class="block font-tactical text-xs uppercase text-gc-secondary mb-1" for="received_resource">{{ __('Receive resource') }}</label>
                        <select id="received_resource" name="received_resource" class="gc-admin-input w-full">
                            @foreach ($resources as $resource)
                                <option value="{{ $resource }}" @selected(request('received_resource', old('received_resource')) === $resource)>{{ $resourceLabels[$resource] }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="md:col-span-3 flex gap-3">
                        <button type="submit" class="gc-admin-btn gc-admin-btn--primary">{{ __('Preview trade') }}</button>
                        <a href="{{ route('market.index') }}" class="gc-admin-btn">{{ __('Clear') }}</a>
                    </div>
                </form>

                @if ($errors->any())
                    <div class="mt-4 rounded-lg border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-200">
                        {{ $errors->first() }}
                    </div>
                @endif

                @if ($preview)
                    <div class="mt-5 rounded-xl border border-gc-accent/20 bg-gc-s1/80 p-4 space-y-3">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <p class="gc-section-subtitle">{{ __('Trade preview') }}</p>
                                <p class="font-sans text-xs text-gc-secondary mt-1">
                                    {{ __('Spread :spread%% already included in the quote.', ['spread' => rtrim(rtrim(number_format($preview['spread_percent'], 2, '.', ''), '0'), '.')]) }}
                                </p>
                            </div>
                            <p class="font-tactical text-lg text-gc-accent">
                                {{ number_format($preview['sold_amount']) }} {{ $resourceLabels[$preview['sold_resource']] }}
                                <span class="text-gc-muted">→</span>
                                {{ number_format($preview['received_amount']) }} {{ $resourceLabels[$preview['received_resource']] }}
                            </p>
                        </div>

                        <div class="grid gap-3 md:grid-cols-3 text-sm">
                            <div class="gc-stat-card">
                                <p class="gc-resource-meter__label">{{ __('Effective rate') }}</p>
                                <p class="gc-stat-value mt-2 text-xl">{{ number_format($preview['effective_rate'], 4) }}</p>
                            </div>
                            <div class="gc-stat-card">
                                <p class="gc-resource-meter__label">{{ __('Sell unit value') }}</p>
                                <p class="gc-stat-value mt-2 text-xl">{{ number_format($preview['sell_unit_value'], 4) }}</p>
                            </div>
                            <div class="gc-stat-card">
                                <p class="gc-resource-meter__label">{{ __('Buy unit value') }}</p>
                                <p class="gc-stat-value mt-2 text-xl">{{ number_format($preview['buy_unit_value'], 4) }}</p>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('market.trade') }}">
                            @csrf
                            <input type="hidden" name="sold_resource" value="{{ $preview['sold_resource'] }}">
                            <input type="hidden" name="sold_amount" value="{{ $preview['sold_amount'] }}">
                            <input type="hidden" name="received_resource" value="{{ $preview['received_resource'] }}">
                            <button type="submit" class="gc-admin-btn gc-admin-btn--primary">{{ __('Confirm trade') }}</button>
                        </form>
                    </div>
                @endif
            </section>

            <aside class="gc-panel gc-panel-body">
                <h2 class="gc-section-title mb-3">{{ __('Recent trades') }}</h2>
                <ul class="space-y-3">
                    @forelse ($recentTrades as $trade)
                        <li class="rounded-lg border border-gc-border/70 bg-gc-s1/60 px-3 py-3">
                            <p class="font-mono text-xs text-gc-secondary">{{ $trade->created_at?->format('Y-m-d H:i') }} UTC</p>
                            <p class="font-sans text-sm mt-1">
                                {{ __('Sold :soldAmount :sold for :receivedAmount :received', [
                                    'soldAmount' => number_format($trade->sold_amount),
                                    'sold' => $resourceLabels[$trade->sold_resource] ?? $trade->sold_resource,
                                    'receivedAmount' => number_format($trade->received_amount),
                                    'received' => $resourceLabels[$trade->received_resource] ?? $trade->received_resource,
                                ]) }}
                            </p>
                        </li>
                    @empty
                        <li class="text-sm text-gc-secondary">{{ __('No market trades logged yet.') }}</li>
                    @endforelse
                </ul>
            </aside>
        </div>
    </div>
</x-commander-layout>
