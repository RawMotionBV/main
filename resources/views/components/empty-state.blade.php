@props([
    'title',
    'body' => null,
    'icon' => '—',
])

<div {{ $attributes->merge(['class' => 'gc-empty']) }}>
    <p class="gc-empty-title">{{ $icon }} {{ $title }}</p>
    @if ($body)
        <p class="gc-empty-body">{{ $body }}</p>
    @endif
</div>
