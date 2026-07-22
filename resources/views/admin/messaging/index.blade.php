<x-admin-layout>
    <x-slot name="header">
        @include('admin.partials.page-header', ['title' => __('Player messaging')])
    </x-slot>

    @if (session('status'))
        <div class="gc-panel gc-panel-body mb-6 border-l-2 border-gc-accent">
            <p class="text-sm text-gc-accent">{{ session('status') }}</p>
        </div>
    @endif

    <div class="mb-4 flex justify-end">
        @can(\App\Support\AdminPermission::MESSAGING_SEND)
            <a href="{{ route('admin.messaging.create') }}" class="gc-admin-btn gc-admin-btn--primary">{{ __('Send message') }}</a>
        @endcan
    </div>

    <form method="GET" action="{{ route('admin.messaging.index') }}" class="gc-panel gc-panel-body mb-6 flex flex-wrap gap-4 items-end text-sm">
        <label class="space-y-1">
            <span class="gc-label-tactical block">{{ __('Category') }}</span>
            <select name="category" class="gc-admin-input">
                <option value="">{{ __('All') }}</option>
                @foreach ($categories as $category)
                    <option value="{{ $category }}" @selected($filters['category'] === $category)>{{ ucfirst($category) }}</option>
                @endforeach
            </select>
        </label>
        <label class="space-y-1">
            <span class="gc-label-tactical block">{{ __('Audience') }}</span>
            <select name="audience_type" class="gc-admin-input">
                <option value="">{{ __('All') }}</option>
                @foreach ($audienceTypes as $audienceType)
                    <option value="{{ $audienceType }}" @selected($filters['audience_type'] === $audienceType)>{{ ucfirst(str_replace('_', ' ', $audienceType)) }}</option>
                @endforeach
            </select>
        </label>
        <button type="submit" class="gc-admin-btn">{{ __('Filter') }}</button>
    </form>

    <section class="gc-panel gc-panel-body overflow-x-auto">
        <h2 class="gc-section-title">{{ __('Sent history') }}</h2>
        <table class="gc-admin-table text-sm mt-3">
            <thead>
                <tr>
                    <th>#</th>
                    <th>{{ __('Category') }}</th>
                    <th>{{ __('Title') }}</th>
                    <th>{{ __('Audience') }}</th>
                    <th class="text-right">{{ __('Recipients') }}</th>
                    <th>{{ __('Sent') }}</th>
                    <th>{{ __('By') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($campaigns as $campaign)
                    <tr>
                        <td class="gc-data">{{ $campaign->id }}</td>
                        <td>{{ ucfirst($campaign->category) }}</td>
                        <td>{{ $campaign->title }}</td>
                        <td>{{ ucfirst(str_replace('_', ' ', $campaign->audience_type)) }}</td>
                        <td class="text-right gc-data">{{ number_format($campaign->recipient_count) }}</td>
                        <td>{{ $campaign->sent_at?->format('Y-m-d H:i') }}</td>
                        <td>{{ $campaign->createdBy?->name ?? __('System') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-gc-muted py-6">{{ __('No sent messages yet.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="mt-4">{{ $campaigns->links() }}</div>
    </section>
</x-admin-layout>
