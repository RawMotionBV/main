<x-admin-layout>
    <x-slot name="header">
        @include('admin.partials.page-header', ['title' => __('Game overview')])
    </x-slot>

    <div class="space-y-5 pt-5">
        <section class="gc-panel p-4">
            <h2 class="gc-section-title">{{ __('Counts') }}</h2>
            <dl class="grid grid-cols-2 gap-3 font-mono text-sm">
                @foreach ($stats as $label => $value)
                    <div class="rounded-md bg-gc-surface/50 border border-gc-border/60 px-3 py-2 flex justify-between">
                        <dt class="text-gc-muted capitalize">{{ str_replace('_', ' ', $label) }}</dt>
                        <dd class="text-gc-text tabular-nums">{{ number_format($value) }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>

        <section class="gc-panel p-4">
            <h2 class="gc-section-title">{{ __('Game tick') }}</h2>
            <dl class="space-y-2 font-mono text-xs text-gc-muted">
                <div class="flex justify-between gap-2">
                    <dt>{{ __('Due mission runs') }}</dt>
                    <dd class="text-gc-text tabular-nums">{{ number_format($gameTick['due_mission_runs']) }}</dd>
                </div>
                <div class="flex justify-between gap-2">
                    <dt>{{ __('Last tick (UTC)') }}</dt>
                    <dd class="text-gc-text">
                        @if ($gameTick['last_run'])
                            {{ $gameTick['last_run']['ran_at'] ?? '—' }}
                        @else
                            {{ __('Never (run game:tick or scheduler)') }}
                        @endif
                    </dd>
                </div>
                @if ($gameTick['last_run']['totals'] ?? null)
                    <div class="flex justify-between gap-2">
                        <dt>{{ __('Last tick totals') }}</dt>
                        <dd class="text-gc-text tabular-nums">
                            P {{ $gameTick['last_run']['totals']['processed'] }}
                            · S {{ $gameTick['last_run']['totals']['skipped'] }}
                            · E {{ $gameTick['last_run']['totals']['errors'] }}
                        </dd>
                    </div>
                @endif
            </dl>
            <p class="font-mono text-[10px] text-gc-muted mt-3 leading-relaxed">
                {{ __('Production: cron * * * * * php artisan schedule:run. Dev: php artisan schedule:work') }}
            </p>
        </section>

        <section class="gc-panel p-4">
            <h2 class="gc-section-title">{{ __('Newest players') }}</h2>
            <ul class="space-y-2 font-mono text-xs">
                @foreach ($newestPlayers as $player)
                    <li class="flex justify-between gap-2">
                        <a href="{{ route('admin.players.show', $player) }}" class="text-gc-cyan hover:underline truncate">
                            {{ $player->name }}
                            @if ($player->roles->isNotEmpty())
                                <span class="text-amber-400 text-[10px]">[{{ $player->roles->pluck('name')->join(', ') }}]</span>
                            @elseif ($player->is_admin)
                                <span class="text-amber-400">[admin]</span>
                            @endif
                        </a>
                        <span class="text-gc-muted shrink-0">{{ $player->created_at->format('Y-m-d') }}</span>
                    </li>
                @endforeach
            </ul>
        </section>

        <section class="gc-panel p-4">
            <h2 class="gc-section-title">{{ __('Recent event log') }}</h2>
            <ul class="space-y-1 max-h-64 overflow-y-auto">
                @foreach ($recentEvents as $event)
                    <li class="gc-log-entry">
                        <span class="text-gc-cyan/70">{{ $event->happened_at->format('m-d H:i') }}</span>
                        <span class="text-gc-muted">[{{ $event->category }}]</span>
                        {{ $event->user?->email ?? '?' }} — {{ $event->title }}
                    </li>
                @endforeach
            </ul>
        </section>
    </div>
</x-admin-layout>
