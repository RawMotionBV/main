@props(['module'])

@php
    $def = \App\Services\AdminImportExport\ModuleRegistry::get($module);
@endphp

@if ($def && auth()->user()->can($def['permission']))
    <a href="{{ route('admin.import-export.show', $module) }}" {{ $attributes->merge(['class' => 'gc-admin-btn text-xs']) }}>
        {{ __('Import / export') }}
    </a>
@endif
