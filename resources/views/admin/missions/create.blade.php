<x-admin-layout>
    <x-slot name="header">
        @include('admin.partials.page-header', ['title' => __('New mission')])
    </x-slot>

    <div class="gc-panel gc-panel-body">
        @include('admin.missions._form', [
            'action' => route('admin.missions.store'),
            'submitLabel' => __('Create mission'),
        ])
    </div>
</x-admin-layout>
