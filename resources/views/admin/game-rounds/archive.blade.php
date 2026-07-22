<x-admin-layout>
    <x-slot name="header">
        @include('admin.partials.page-header', ['title' => __('Archive: :name', ['name' => $round->name])])
    </x-slot>

    <div class="gc-panel gc-panel-body max-w-3xl space-y-4 text-sm">
        <p class="text-gc-muted">{{ __('Archived :at by :who', [
            'at' => $archive->archived_at->format('Y-m-d H:i'),
            'who' => $archive->triggeredBy?->name ?? __('system'),
        ]) }}</p>

        <h2 class="gc-section-title">{{ __('Totals') }}</h2>
        <ul class="gc-data text-xs space-y-1">
            @foreach ($archive->summary['totals'] ?? [] as $k => $v)
                <li>{{ $k }}: {{ $v }}</li>
            @endforeach
        </ul>

        <h2 class="gc-section-title">{{ __('Top credits') }}</h2>
        <ol class="list-decimal list-inside text-xs space-y-1">
            @foreach ($archive->summary['leaderboards']['top_credits'] ?? [] as $row)
                <li>{{ $row['name'] ?? '?' }} — {{ number_format($row['credits'] ?? 0) }} CR</li>
            @endforeach
        </ol>

        <h2 class="gc-section-title">{{ __('Top level') }}</h2>
        <ol class="list-decimal list-inside text-xs space-y-1">
            @foreach ($archive->summary['leaderboards']['top_level'] ?? [] as $row)
                <li>{{ $row['name'] ?? '?' }} — L{{ $row['level'] ?? 0 }}</li>
            @endforeach
        </ol>

        <h2 class="gc-section-title">{{ __('Reset report') }}</h2>
        <pre class="text-xs bg-gc-s0 border border-gc-border rounded p-3 overflow-x-auto">{{ json_encode($archive->reset_report, JSON_PRETTY_PRINT) }}</pre>
    </div>
</x-admin-layout>
