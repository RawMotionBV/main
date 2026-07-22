<x-admin-layout>
    <x-slot name="header">
        @include('admin.partials.page-header', ['title' => __('Admin users')])
    </x-slot>

    <div class="gc-panel gc-panel-body overflow-x-auto">
        <table class="gc-admin-table">
            <thead>
                <tr>
                    <th>{{ __('Name') }}</th>
                    <th>{{ __('Email') }}</th>
                    <th>{{ __('Roles') }}</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($staff as $member)
                    <tr>
                        <td class="font-medium text-gc-text">{{ $member->name }}</td>
                        <td class="text-gc-secondary">{{ $member->email }}</td>
                        <td class="text-xs text-gc-muted">
                            {{ $member->roles->pluck('label')->join(', ') }}
                        </td>
                        <td class="text-right">
                            <a href="{{ route('admin.staff.edit', $member) }}" class="text-gc-accent hover:underline">{{ __('Edit roles') }}</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="text-center text-gc-muted py-6">{{ __('No users with admin roles yet.') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <p class="mt-4 text-xs text-gc-muted max-w-2xl">
        {{ __('Assign roles to any user via their edit page. Users need at least the “Access admin panel” permission (via a role) to open /admin.') }}
    </p>
</x-admin-layout>
