@props(['value'])

<label {{ $attributes->merge(['class' => 'gc-label-tactical block']) }}>
    {{ $value ?? $slot }}
</label>
