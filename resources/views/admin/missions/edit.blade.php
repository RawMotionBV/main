<x-admin-layout>
    <x-slot name="header">
        @include('admin.partials.page-header', ['title' => __('Edit mission')])
    </x-slot>

    <div class="gc-panel gc-panel-body space-y-6">
        @include('admin.missions._form', [
            'action' => route('admin.missions.update', $mission),
            'method' => 'PUT',
            'submitLabel' => __('Save mission'),
        ])

        @if (! $mission->missionRuns()->exists())
            <form method="POST" action="{{ route('admin.missions.destroy', $mission) }}" onsubmit="return confirm(@js(__('Delete this mission?')))">
                @csrf
                @method('DELETE')
                <button type="submit" class="gc-admin-btn gc-admin-btn--danger">{{ __('Delete mission') }}</button>
            </form>
        @endif
    </div>
</x-admin-layout>
