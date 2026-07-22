<x-admin-layout>
    <x-slot name="header">
        @include('admin.partials.page-header', ['title' => __('Edit admin roles')])
    </x-slot>

    @if (session('status'))
        <p class="mb-4 text-sm text-gc-accent">{{ session('status') }}</p>
    @endif

    <div class="gc-panel gc-panel-body max-w-lg">
        <p class="text-sm text-gc-secondary mb-4">
            <span class="font-medium text-gc-text">{{ $user->name }}</span>
            <span class="text-gc-muted">· {{ $user->email }}</span>
        </p>

        <form method="POST" action="{{ route('admin.staff.update', $user) }}" class="space-y-4">
            @csrf
            @method('PUT')

            <fieldset class="space-y-2">
                <legend class="gc-label-tactical mb-2">{{ __('Roles') }}</legend>
                @foreach ($roles as $role)
                    <label class="flex items-center gap-2 text-sm text-gc-text">
                        <input
                            type="checkbox"
                            name="role_ids[]"
                            value="{{ $role->id }}"
                            @checked($user->roles->contains('id', $role->id))
                            class="rounded border-gc-border bg-gc-s0 text-gc-accent"
                        >
                        <span>{{ $role->label }}</span>
                        <span class="text-xs text-gc-muted font-mono">({{ $role->name }})</span>
                    </label>
                @endforeach
            </fieldset>

            <button type="submit" class="gc-admin-btn gc-admin-btn--primary">{{ __('Save roles') }}</button>
            <a href="{{ route('admin.staff.index') }}" class="gc-admin-btn">{{ __('Back') }}</a>
        </form>
    </div>
</x-admin-layout>
