@php
    $s = $summary;
@endphp
<x-admin-layout>
    <x-slot name="header">
        @include('admin.partials.page-header', ['title' => __('Support & feedback')])
    </x-slot>

    <p class="text-xs text-gc-muted mb-4 max-w-3xl">
        {{ __('Unified queue for player suggestions, bug reports, and support requests. Use filters to isolate spikes, recurring categories, and unresolved issues.') }}
    </p>

    <form method="GET" action="{{ route('admin.support.index') }}" class="gc-panel gc-panel-body mb-6 flex flex-wrap gap-4 items-end text-sm">
        @foreach ([
            'type' => $types,
            'status' => $statuses,
            'category' => $categories,
            'priority' => $priorities,
        ] as $name => $options)
            <label class="space-y-1">
                <span class="gc-label-tactical block">{{ ucfirst(str_replace('_', ' ', $name)) }}</span>
                <select name="{{ $name }}" class="gc-admin-input">
                    <option value="">{{ __('All') }}</option>
                    @foreach ($options as $option)
                        <option value="{{ $option }}" @selected($filters[$name] === $option)>{{ ucfirst(str_replace('_', ' ', $option)) }}</option>
                    @endforeach
                </select>
            </label>
        @endforeach
        <label class="space-y-1">
            <span class="gc-label-tactical block">{{ __('From') }}</span>
            <input type="date" name="from" value="{{ $filters['from'] }}" class="gc-admin-input">
        </label>
        <label class="space-y-1">
            <span class="gc-label-tactical block">{{ __('To') }}</span>
            <input type="date" name="to" value="{{ $filters['to'] }}" class="gc-admin-input">
        </label>
        <button type="submit" class="gc-admin-btn gc-admin-btn--primary">{{ __('Apply filters') }}</button>
    </form>

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4 mb-6">
        <div class="gc-panel p-4">
            <p class="gc-label-tactical">{{ __('Total tickets') }}</p>
            <p class="text-2xl font-tactical gc-data">{{ number_format($s['total']) }}</p>
        </div>
        <div class="gc-panel p-4">
            <p class="gc-label-tactical">{{ __('Unresolved') }}</p>
            <p class="text-2xl font-tactical gc-data">{{ number_format($s['unresolved']) }}</p>
        </div>
        <div class="gc-panel p-4">
            <p class="gc-label-tactical">{{ __('Urgent') }}</p>
            <p class="text-2xl font-tactical gc-data">{{ number_format($s['urgent']) }}</p>
        </div>
        <div class="gc-panel p-4">
            <p class="gc-label-tactical">{{ __('Current round volume') }}</p>
            <p class="text-2xl font-tactical gc-data">{{ number_format($s['current_round_volume']) }}</p>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-2 mb-6">
        @include('admin.balance.partials.bar-chart', [
            'title' => __('Support volume by day'),
            'items' => $charts['volume_by_day'],
            'unit' => __('tickets'),
        ])
        @include('admin.balance.partials.bar-chart', [
            'title' => __('Top categories'),
            'items' => $charts['top_categories'],
            'unit' => __('tickets'),
        ])
    </div>

    <section class="gc-panel gc-panel-body overflow-x-auto">
        <h2 class="gc-section-title">{{ __('Ticket queue') }}</h2>
        <table class="gc-admin-table text-sm mt-3">
            <thead>
                <tr>
                    <th>#</th>
                    <th>{{ __('Type') }}</th>
                    <th>{{ __('Subject') }}</th>
                    <th>{{ __('Category') }}</th>
                    <th>{{ __('Priority') }}</th>
                    <th>{{ __('Status') }}</th>
                    <th>{{ __('Player') }}</th>
                    <th>{{ __('Assigned') }}</th>
                    <th>{{ __('Created') }}</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($tickets as $ticket)
                    <tr>
                        <td class="gc-data">{{ $ticket->id }}</td>
                        <td>{{ ucfirst($ticket->type) }}</td>
                        <td>{{ $ticket->subject }}</td>
                        <td>{{ ucfirst(str_replace('_', ' ', $ticket->category)) }}</td>
                        <td>{{ ucfirst($ticket->priority) }}</td>
                        <td>{{ ucfirst(str_replace('_', ' ', $ticket->status)) }}</td>
                        <td>{{ $ticket->user?->name ?? __('Unknown') }}</td>
                        <td>{{ $ticket->assignedAdmin?->name ?? '—' }}</td>
                        <td>{{ $ticket->created_at->format('Y-m-d H:i') }}</td>
                        <td class="text-right"><a href="{{ route('admin.support.show', $ticket) }}" class="text-gc-accent hover:underline">{{ __('Open') }}</a></td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="text-center text-gc-muted py-6">{{ __('No tickets match the current filters.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="mt-4">{{ $tickets->links() }}</div>
    </section>
</x-admin-layout>
