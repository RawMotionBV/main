<section class="gc-panel gc-panel-body">
    <h2 class="gc-section-title text-base">{{ $title }}</h2>
    @if (empty($items))
        <p class="text-sm text-gc-muted">{{ __('No data for chart.') }}</p>
    @else
        <ul class="space-y-2 mt-3">
            @foreach ($items as $item)
                <li>
                    <div class="flex justify-between text-xs text-gc-secondary mb-0.5 gap-2">
                        <span class="truncate">{{ $item['label'] }}</span>
                        <span class="gc-data shrink-0">{{ $item['value'] }} {{ $unit }}</span>
                    </div>
                    <div class="gc-balance-bar-track">
                        <div class="gc-balance-bar-fill" style="width: {{ $item['percent'] }}%"></div>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</section>
