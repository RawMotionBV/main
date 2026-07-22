<x-admin-layout>
    <x-slot name="header">
        @include('admin.partials.page-header', [
            'title' => __('Resource market'),
            'description' => __('Manage fixed system exchange rates, storage caps, and review recent trades.'),
        ])
    </x-slot>

    <div class="space-y-6">
        <section class="gc-panel gc-panel-body">
            <form method="POST" action="{{ route('admin.market.update') }}" class="space-y-6">
                @csrf
                @method('PUT')

                <div class="max-w-xs">
                    <label class="block font-tactical text-xs uppercase text-gc-secondary mb-1" for="spread_percent">{{ __('Spread percent') }}</label>
                    <input id="spread_percent" type="number" step="0.01" min="0" max="95" name="spread_percent" value="{{ old('spread_percent', $spreadPercent) }}" class="gc-admin-input w-full">
                    <p class="text-xs text-gc-muted mt-1">{{ __('The spread is the built-in fee. Buy quotes get more expensive while sell quotes get cheaper.') }}</p>
                </div>

                <div class="grid gap-6 lg:grid-cols-2">
                    <section class="gc-panel p-4">
                        <h2 class="gc-section-title mb-3">{{ __('Base values') }}</h2>
                        <div class="space-y-3">
                            @foreach ($resources as $resource)
                                <div>
                                    <label class="block font-tactical text-xs uppercase text-gc-secondary mb-1" for="base_values_{{ $resource }}">{{ ucfirst($resource) }}</label>
                                    <input id="base_values_{{ $resource }}" type="number" step="0.01" min="0.01" name="base_values[{{ $resource }}]" value="{{ old('base_values.'.$resource, $baseValues[$resource]) }}" class="gc-admin-input w-full">
                                </div>
                            @endforeach
                        </div>
                    </section>

                    <section class="gc-panel p-4">
                        <h2 class="gc-section-title mb-3">{{ __('Tradable resources') }}</h2>
                        <div class="space-y-3">
                            @foreach ($resources as $resource)
                                <label class="flex items-center gap-3 text-sm">
                                    <input type="checkbox" name="enabled_resources[]" value="{{ $resource }}" @checked(in_array($resource, old('enabled_resources', array_keys($enabled)), true)) class="rounded border-gc-border">
                                    <span>{{ ucfirst($resource) }}</span>
                                </label>
                            @endforeach
                        </div>
                    </section>
                </div>

                <button type="submit" class="gc-admin-btn gc-admin-btn--primary">{{ __('Save market settings') }}</button>
            </form>
        </section>

        <section class="gc-panel gc-panel-body">
            <h2 class="gc-section-title mb-3">{{ __('Derived exchange rates') }}</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="text-left text-gc-secondary">
                        <tr>
                            <th class="py-2 pr-4">{{ __('Sell') }}</th>
                            <th class="py-2 pr-4">{{ __('Receive') }}</th>
                            <th class="py-2 pr-4">{{ __('Rate per 1 sold') }}</th>
                            <th class="py-2 pr-4">{{ __('Quote') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($exchangePairs as $pair)
                            <tr class="border-t border-gc-border/60">
                                <td class="py-2 pr-4">{{ ucfirst($pair['sold_resource']) }}</td>
                                <td class="py-2 pr-4">{{ ucfirst($pair['received_resource']) }}</td>
                                <td class="py-2 pr-4 font-mono">{{ number_format($pair['effective_rate'], 6) }}</td>
                                <td class="py-2 pr-4 text-gc-secondary">{{ __('1 :from -> :amount :to', ['from' => $pair['sold_resource'], 'amount' => number_format($pair['received_amount']), 'to' => $pair['received_resource']]) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <section class="gc-panel gc-panel-body">
            <h2 class="gc-section-title mb-3">{{ __('Transaction log') }}</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="text-left text-gc-secondary">
                        <tr>
                            <th class="py-2 pr-4">{{ __('When') }}</th>
                            <th class="py-2 pr-4">{{ __('Player') }}</th>
                            <th class="py-2 pr-4">{{ __('Round') }}</th>
                            <th class="py-2 pr-4">{{ __('Sold') }}</th>
                            <th class="py-2 pr-4">{{ __('Received') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($transactions as $trade)
                            <tr class="border-t border-gc-border/60">
                                <td class="py-2 pr-4 font-mono text-xs">{{ $trade->created_at?->format('Y-m-d H:i:s') }} UTC</td>
                                <td class="py-2 pr-4">{{ $trade->user?->name ?? __('Unknown') }}</td>
                                <td class="py-2 pr-4">{{ $trade->gameRound?->name ?? __('None') }}</td>
                                <td class="py-2 pr-4">{{ number_format($trade->sold_amount) }} {{ ucfirst($trade->sold_resource) }}</td>
                                <td class="py-2 pr-4">{{ number_format($trade->received_amount) }} {{ ucfirst($trade->received_resource) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-3 text-gc-secondary">{{ __('No market trades recorded yet.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                {{ $transactions->links() }}
            </div>
        </section>
    </div>
</x-admin-layout>
