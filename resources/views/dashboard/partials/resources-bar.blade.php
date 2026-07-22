@props(['playerResource' => null, 'class' => ''])

@if ($playerResource)
    <div class="{{ $class }} gc-resources-bar" role="region" aria-label="{{ __('Resource stores') }}">
        @foreach ([
            ['key' => 'credits', 'label' => __('Credits'), 'short' => 'CR', 'icon' => '◎'],
            ['key' => 'iron', 'label' => __('Metal'), 'short' => __('Fe'), 'icon' => '◆'],
            ['key' => 'crystal', 'label' => __('Crystal'), 'short' => __('Cr'), 'icon' => '◇'],
            ['key' => 'gas', 'label' => __('Energy'), 'short' => __('En'), 'icon' => '○'],
        ] as $resource)
            <div class="gc-resources-bar__item" title="{{ $resource['label'] }}">
                <span class="gc-resources-bar__icon" aria-hidden="true">{{ $resource['icon'] }}</span>
                <span class="gc-resources-bar__label hidden sm:inline">{{ $resource['label'] }}</span>
                <span class="gc-resources-bar__value gc-data">{{ number_format($playerResource->{$resource['key']}) }}</span>
                <span class="gc-resources-bar__unit text-gc-muted text-[10px]">{{ $resource['short'] }}</span>
            </div>
        @endforeach
    </div>
@endif
