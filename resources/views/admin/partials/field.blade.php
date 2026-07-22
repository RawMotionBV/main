@props(['label', 'name', 'type' => 'text', 'value' => '', 'required' => false, 'help' => null])

<div>
    <label for="{{ $name }}" class="block font-tactical text-xs uppercase tracking-wide text-gc-secondary mb-1">{{ $label }}</label>
    @if ($type === 'textarea')
        <textarea id="{{ $name }}" name="{{ $name }}" rows="4" @required($required)
            class="gc-admin-input w-full">{{ old($name, $value) }}</textarea>
    @elseif ($type === 'checkbox')
        <input type="hidden" name="{{ $name }}" value="0">
        <input type="checkbox" id="{{ $name }}" name="{{ $name }}" value="1" @checked(old($name, $value))
            class="rounded border-gc-border bg-gc-s2 text-gc-accent">
    @else
        <input type="{{ $type }}" id="{{ $name }}" name="{{ $name }}" value="{{ old($name, $value) }}" @required($required)
            class="gc-admin-input w-full">
    @endif
    @if ($help)
        <p class="text-xs text-gc-muted mt-1">{{ $help }}</p>
    @endif
</div>
