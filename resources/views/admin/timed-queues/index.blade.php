<x-admin-layout>
    <x-slot name="header">
        @include('admin.partials.page-header', ['title' => __('Timed queues')])
    </x-slot>

    <p class="text-xs text-gc-muted mb-4 max-w-3xl">
        {{ __('Active items past their completion time (scheduler lag). Force-complete or cancel with optional refund.') }}
    </p>

    @if (session('status'))
        <p class="gc-panel gc-panel-body text-sm text-gc-success mb-4">{{ session('status') }}</p>
    @endif

    <div class="gc-panel overflow-x-auto">
        <table class="gc-admin-table w-full text-sm">
            <thead>
                <tr>
                    <th>{{ __('ID') }}</th>
                    <th>{{ __('Player') }}</th>
                    <th>{{ __('Type') }}</th>
                    <th>{{ __('Subject') }}</th>
                    <th>{{ __('Due') }}</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($stuckItems as $item)
                    <tr>
                        <td class="gc-data">{{ $item->id }}</td>
                        <td>{{ $item->user?->email }}</td>
                        <td>{{ $item->queue_type->value }}</td>
                        <td>{{ $item->meta['title'] ?? $item->subject_key }}</td>
                        <td class="gc-data">{{ $item->completes_at?->toDateTimeString() }}</td>
                        <td class="text-right space-x-2 whitespace-nowrap">
                            <form method="POST" action="{{ route('admin.timed-queues.force-complete', $item) }}" class="inline">
                                @csrf
                                <button type="submit" class="gc-admin-btn text-xs">{{ __('Force complete') }}</button>
                            </form>
                            <form method="POST" action="{{ route('admin.timed-queues.cancel', $item) }}" class="inline">
                                @csrf
                                <input type="hidden" name="refund" value="1">
                                <button type="submit" class="gc-admin-btn text-xs">{{ __('Cancel + refund') }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-gc-muted py-6">{{ __('No stuck queue items.') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-admin-layout>
