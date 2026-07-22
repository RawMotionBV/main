@php
    $roundMeta = $summary['round'] ?? [];
    $highlights = $summary['highlights'] ?? [];
    $economy = $summary['economy'] ?? [];
    $totals = $summary['totals'] ?? [];
    $topCredits = $summary['standings_snapshot']['by_credits'] ?? $summary['leaderboards']['top_credits'] ?? [];
    $topLevel = $summary['standings_snapshot']['by_level'] ?? $summary['leaderboards']['top_level'] ?? [];
    $factions = $summary['factions']['top_by_reputation'] ?? [];
@endphp
<x-admin-layout>
    <x-slot name="header">
        @include('admin.partials.page-header', [
            'title' => $is_candidate
                ? __('End-of-season preview: :name', ['name' => $round->name])
                : __('Season report: :name', ['name' => $round->name]),
        ])
    </x-slot>

    @if ($is_candidate)
        <div class="gc-panel gc-panel-body mb-6 max-w-4xl border-l-2 border-amber-500/80">
            <p class="text-sm text-amber-200/90">{{ __('Live preview from current standings. The frozen report is created when you run rollover (before player reset).') }}</p>
        </div>
    @elseif ($archive)
        <div class="gc-panel gc-panel-body mb-6 max-w-4xl text-sm space-y-1">
            <p class="text-gc-muted">
                {{ __('Archived :at', ['at' => $archive->archived_at->format('Y-m-d H:i')]) }}
                @if ($archive->report_finalized_at)
                    · {{ __('Report finalized :at', ['at' => $archive->report_finalized_at->format('Y-m-d H:i')]) }}
                @endif
                @if ($archive->rewards_assigned_at)
                    · {{ __('Rewards processed :at', ['at' => $archive->rewards_assigned_at->format('Y-m-d H:i')]) }}
                @endif
            </p>
            @if (session('reward_result'))
                @php($rr = session('reward_result'))
                <p class="text-gc-accent">{{ __('Granted :g rewards (:s skipped as duplicates).', ['g' => $rr['granted'] ?? 0, 's' => $rr['skipped'] ?? 0]) }}</p>
            @endif
        </div>
    @endif

    <div class="grid gap-6 max-w-4xl">
        <section class="gc-panel gc-panel-body">
            <h2 class="gc-section-title">{{ __('Season overview') }}</h2>
            <dl class="text-sm gc-data grid sm:grid-cols-2 gap-x-6 gap-y-2 mt-3">
                <div><dt class="text-gc-muted">{{ __('Name') }}</dt><dd>{{ $roundMeta['name'] ?? $round->name }}</dd></div>
                <div><dt class="text-gc-muted">{{ __('Sequence') }}</dt><dd>#{{ $roundMeta['sequence'] ?? $round->sequence }}</dd></div>
                <div><dt class="text-gc-muted">{{ __('Start') }}</dt><dd>{{ isset($roundMeta['start_at']) ? \Illuminate\Support\Carbon::parse($roundMeta['start_at'])->format('Y-m-d H:i') : ($round->start_at?->format('Y-m-d H:i') ?? '—') }}</dd></div>
                <div><dt class="text-gc-muted">{{ __('End') }}</dt><dd>{{ isset($roundMeta['end_at']) ? \Illuminate\Support\Carbon::parse($roundMeta['end_at'])->format('Y-m-d H:i') : ($round->end_at?->format('Y-m-d H:i') ?? '—') }}</dd></div>
                <div><dt class="text-gc-muted">{{ __('Duration') }}</dt><dd>{{ $roundMeta['duration_weeks'] ?? $round->duration_weeks }} {{ __('weeks') }}</dd></div>
                <div><dt class="text-gc-muted">{{ __('Status') }}</dt><dd>{{ $roundMeta['status'] ?? $round->lifecycleLabel() }}</dd></div>
                <div><dt class="text-gc-muted">{{ __('Participants') }}</dt><dd>{{ $totals['players'] ?? '—' }}</dd></div>
                <div><dt class="text-gc-muted">{{ __('Snapshot') }}</dt><dd class="text-xs">{{ $summary['snapshot_at'] ?? ($is_candidate ? __('live') : '—') }}</dd></div>
            </dl>
            @if (! empty($highlights['narrative']))
                <p class="text-sm text-gc-secondary mt-4 leading-relaxed">{{ $highlights['narrative'] }}</p>
            @endif
            @if (! empty($roundMeta['notes']))
                <p class="text-xs text-gc-muted mt-3">{{ __('Admin notes') }}: {{ $roundMeta['notes'] }}</p>
            @endif
        </section>

        <section class="gc-panel gc-panel-body">
            <h2 class="gc-section-title">{{ __('Winner spotlight') }}</h2>
            <div class="grid sm:grid-cols-3 gap-4 mt-3 text-sm">
                <div class="border border-gc-border rounded p-3">
                    <p class="text-gc-muted text-xs uppercase tracking-wide">{{ __('Economy champion') }}</p>
                    <p class="font-medium mt-1">{{ $highlights['champion']['name'] ?? __('—') }}</p>
                    @if (! empty($highlights['champion']['credits']))
                        <p class="text-gc-accent text-xs mt-1">{{ number_format($highlights['champion']['credits']) }} CR</p>
                    @endif
                </div>
                <div class="border border-gc-border rounded p-3">
                    <p class="text-gc-muted text-xs uppercase tracking-wide">{{ __('Level leader') }}</p>
                    <p class="font-medium mt-1">{{ $highlights['level_leader']['name'] ?? __('—') }}</p>
                    @if (! empty($highlights['level_leader']['level']))
                        <p class="text-gc-accent text-xs mt-1">L{{ $highlights['level_leader']['level'] }}</p>
                    @endif
                </div>
                <div class="border border-gc-border rounded p-3">
                    <p class="text-gc-muted text-xs uppercase tracking-wide">{{ __('Leading faction') }}</p>
                    <p class="font-medium mt-1">{{ $highlights['leading_faction']['name'] ?? __('—') }}</p>
                    @if (! empty($highlights['leading_faction']['total_reputation']))
                        <p class="text-gc-accent text-xs mt-1">{{ number_format($highlights['leading_faction']['total_reputation']) }} {{ __('rep') }}</p>
                    @endif
                </div>
            </div>
        </section>

        <div class="grid md:grid-cols-2 gap-6">
            <section class="gc-panel gc-panel-body overflow-x-auto">
                <h2 class="gc-section-title">{{ __('Top standings — credits') }}</h2>
                <table class="gc-admin-table text-sm mt-3">
                    <thead><tr><th>#</th><th>{{ __('Commander') }}</th><th class="text-right">CR</th></tr></thead>
                    <tbody>
                        @forelse (array_slice($topCredits, 0, 10) as $row)
                            <tr>
                                <td>{{ $row['rank'] ?? '—' }}</td>
                                <td>{{ $row['name'] ?? '?' }}</td>
                                <td class="text-right gc-data">{{ number_format($row['credits'] ?? 0) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-gc-muted">{{ __('No data') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </section>
            <section class="gc-panel gc-panel-body overflow-x-auto">
                <h2 class="gc-section-title">{{ __('Top standings — level') }}</h2>
                <table class="gc-admin-table text-sm mt-3">
                    <thead><tr><th>#</th><th>{{ __('Commander') }}</th><th class="text-right">{{ __('Level') }}</th></tr></thead>
                    <tbody>
                        @forelse (array_slice($topLevel, 0, 10) as $row)
                            <tr>
                                <td>{{ $row['rank'] ?? '—' }}</td>
                                <td>{{ $row['name'] ?? '?' }}</td>
                                <td class="text-right gc-data">L{{ $row['level'] ?? 0 }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-gc-muted">{{ __('No data') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </section>
        </div>

        @if ($economy !== [])
            <section class="gc-panel gc-panel-body">
                <h2 class="gc-section-title">{{ __('Economy totals (at snapshot)') }}</h2>
                <ul class="text-sm gc-data flex flex-wrap gap-4 mt-3">
                    @foreach ($economy as $key => $val)
                        <li>{{ str_replace('_', ' ', $key) }}: {{ number_format($val) }}</li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($factions !== [])
            <section class="gc-panel gc-panel-body overflow-x-auto">
                <h2 class="gc-section-title">{{ __('Factions by reputation') }}</h2>
                <table class="gc-admin-table text-sm mt-3">
                    <thead><tr><th>{{ __('Faction') }}</th><th class="text-right">{{ __('Rep') }}</th><th class="text-right">{{ __('Members') }}</th></tr></thead>
                    <tbody>
                        @foreach ($factions as $f)
                            <tr>
                                <td>{{ $f['name'] ?? '?' }}</td>
                                <td class="text-right">{{ number_format($f['total_reputation'] ?? 0) }}</td>
                                <td class="text-right">{{ $f['members'] ?? 0 }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </section>
        @endif

        @if (! $is_candidate && $archive)
            <section class="gc-panel gc-panel-body">
                <h2 class="gc-section-title">{{ __('Season rewards') }}</h2>
                <p class="text-sm text-gc-muted mb-3">{{ __('Review eligible grants from the frozen standings snapshot, then confirm once. Credits apply to player wallets; titles and badges are recorded for future display.') }}</p>

                @php($pendingCount = collect($rewardPreview)->where('status', 'pending')->count())
                @php($grantedCount = collect($rewardPreview)->where('status', 'granted')->count())

                <p class="text-xs text-gc-muted mb-4">{{ __(':pending pending · :granted already granted', ['pending' => $pendingCount, 'granted' => $grantedCount]) }}</p>

                <div class="overflow-x-auto mb-6">
                    <table class="gc-admin-table text-sm">
                        <thead>
                            <tr>
                                <th>{{ __('Reward') }}</th>
                                <th>{{ __('Player') }}</th>
                                <th>{{ __('Type') }}</th>
                                <th>{{ __('Detail') }}</th>
                                <th>{{ __('Status') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($rewardPreview as $row)
                                <tr>
                                    <td class="text-xs">{{ $row['reward_key'] }}</td>
                                    <td>{{ $row['user_name'] ?? '#' . $row['user_id'] }}</td>
                                    <td>{{ $row['reward_type'] }}</td>
                                    <td class="text-xs gc-data">
                                        @if ($row['reward_type'] === 'credits')
                                            +{{ number_format($row['payload']['amount'] ?? 0) }} CR
                                        @elseif ($row['reward_type'] === 'title')
                                            {{ $row['payload']['title'] ?? $row['reward_label'] }}
                                        @else
                                            {{ $row['reward_label'] }}
                                        @endif
                                    </td>
                                    <td>
                                        @if ($row['status'] === 'granted')
                                            <span class="text-emerald-400/90">{{ __('Granted') }}</span>
                                        @else
                                            <span class="text-amber-300/90">{{ __('Pending') }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-gc-muted">{{ __('No reward rules matched this snapshot.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($pendingCount > 0 && ! $archive->rewards_assigned_at)
                    <form method="POST" action="{{ route('admin.game-rounds.season-rewards.assign', $round) }}" class="max-w-md space-y-3 border border-gc-border rounded p-4">
                        @csrf
                        <p class="text-sm">{{ __('Type GRANT_REWARDS to apply all pending rewards in one transaction.') }}</p>
                        <input type="text" name="confirm_phrase" class="gc-admin-input w-full" placeholder="GRANT_REWARDS" autocomplete="off" required>
                        @error('confirm_phrase')<p class="text-red-400 text-xs">{{ $message }}</p>@enderror
                        @error('rewards')<p class="text-red-400 text-xs">{{ $message }}</p>@enderror
                        <button type="submit" class="gc-admin-btn gc-admin-btn--primary">{{ __('Confirm reward assignment') }}</button>
                    </form>
                @elseif ($archive->rewards_assigned_at)
                    <p class="text-sm text-emerald-400/90">{{ __('This round’s season rewards are finalized.') }}</p>
                @endif

                @if ($grants->isNotEmpty())
                    <h3 class="gc-section-title text-base mt-8">{{ __('Grant history') }}</h3>
                    <table class="gc-admin-table text-xs mt-2">
                        <thead><tr><th>{{ __('When') }}</th><th>{{ __('Player') }}</th><th>{{ __('Reward') }}</th></tr></thead>
                        <tbody>
                            @foreach ($grants as $g)
                                <tr>
                                    <td>{{ $g->granted_at?->format('Y-m-d H:i') }}</td>
                                    <td>{{ $g->user?->name ?? $g->user_id }}</td>
                                    <td>{{ $g->reward_label }} ({{ $g->reward_key }})</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </section>

            @if ($archive->reset_report)
                <details class="gc-panel gc-panel-body">
                    <summary class="gc-section-title cursor-pointer">{{ __('Technical: player reset report') }}</summary>
                    <pre class="text-xs mt-3 overflow-x-auto">{{ json_encode($archive->reset_report, JSON_PRETTY_PRINT) }}</pre>
                </details>
            @endif
        @endif
    </div>

    <div class="flex flex-wrap gap-4 mt-8 text-sm">
        <a href="{{ route('admin.season-reports.index') }}" class="text-gc-accent hover:underline">← {{ __('All season reports') }}</a>
        <a href="{{ route('admin.game-rounds.operations') }}" class="text-gc-accent hover:underline">{{ __('Season operations') }}</a>
        @if ($is_candidate && ! $round->rolled_over_at)
            <a href="{{ route('admin.game-rounds.rollover', $round) }}" class="text-gc-accent hover:underline">{{ __('Rollover preview') }}</a>
        @endif
    </div>
</x-admin-layout>
