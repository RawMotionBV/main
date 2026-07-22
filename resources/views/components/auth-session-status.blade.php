@props(['status'])

@if ($status)
    <div {{ $attributes->merge(['class' => 'gc-flash gc-flash--success']) }}>
        {{ $status }}
    </div>
@endif
