<x-admin-layout>
    <x-slot name="header">
        <header class="border-b border-gc-border/80">
            <div class="max-w-2xl mx-auto px-4 py-4">
                <a href="{{ route('admin.players.index') }}" class="font-mono text-xs text-gc-muted hover:text-gc-cyan">← {{ __('Players') }}</a>
                <h1 class="text-xl font-semibold text-gc-text mt-1">{{ $player->name }}</h1>
                <p class="font-mono text-xs text-gc-muted">{{ $player->email }}</p>
                @can(\App\Support\AdminPermission::USERS_MANAGE)
                    <a href="{{ route('admin.staff.edit', $player) }}" class="text-xs text-gc-accent hover:underline mt-1 inline-block">{{ __('Manage admin roles') }}</a>
                @endcan
            </div>
        </header>
    </x-slot>

    <div class="space-y-5 pt-5">
        @if ($player->playerProfile)
            <section class="gc-panel p-4 font-mono text-xs text-gc-muted space-y-1">
                <p>{{ __('Level :l · Day :d · :faction', [
                    'l' => $player->playerProfile->level,
                    'd' => $player->playerProfile->current_day,
                    'faction' => $player->playerProfile->faction_name,
                ]) }}</p>
                <p>{{ __('Sector: :s', ['s' => $player->playerProfile->currentSector?->name ?? __('none')]) }}</p>
            </section>
        @endif

        @if ($player->playerResource)
            <section class="gc-panel p-4">
                <h2 class="gc-section-title">{{ __('Resources') }}</h2>
                <p class="font-mono text-sm tabular-nums">
                    {{ $player->playerResource->credits }} CR ·
                    {{ $player->playerResource->iron }} iron ·
                    {{ $player->playerResource->crystal }} crystal ·
                    {{ $player->playerResource->gas }} gas
                </p>
            </section>
        @endif

        <section class="gc-panel p-4">
            <h2 class="gc-section-title">{{ __('Ships') }} ({{ $player->ships->count() }})</h2>
            <ul class="space-y-1 font-mono text-[11px] text-gc-muted">
                @forelse ($player->ships as $ship)
                    <li>{{ $ship->name }} · {{ $ship->status->value }} · HP {{ $ship->health }}</li>
                @empty
                    <li>{{ __('No ships') }}</li>
                @endforelse
            </ul>
        </section>

        <section class="gc-panel p-4">
            <h2 class="gc-section-title">{{ __('Mission runs') }}</h2>
            <ul class="space-y-1 font-mono text-[11px] text-gc-muted max-h-40 overflow-y-auto">
                @forelse ($player->missionRuns as $run)
                    <li>{{ $run->mission?->title }} · {{ $run->status->value }}</li>
                @empty
                    <li>{{ __('None') }}</li>
                @endforelse
            </ul>
        </section>

        @if ($reputationRows->isNotEmpty())
            <section class="gc-panel p-4">
                <h2 class="gc-section-title">{{ __('Faction reputation') }}</h2>
                <ul class="space-y-1 font-mono text-[11px]">
                    @foreach ($reputationRows as $row)
                        <li class="flex justify-between">
                            <span class="text-gc-text">{{ $row['faction']?->name }}</span>
                            <span>{{ $row['stance']->value }} ({{ $row['value'] }})</span>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        <section class="gc-panel p-4">
            <h2 class="gc-section-title">{{ __('Dev actions') }}</h2>
            <p class="font-mono text-[10px] text-gc-muted mb-3">{{ __('Logged on the target player as category admin.') }}</p>

            <form method="POST" action="{{ route('admin.players.grant-resources', $player) }}" class="space-y-2 mb-4">
                @csrf
                <p class="font-mono text-xs text-gc-text">{{ __('Grant resources') }}</p>
                <div class="grid grid-cols-2 gap-2">
                    <input type="number" name="credits" min="0" placeholder="Credits" class="rounded-md bg-gc-surface border border-gc-border px-2 py-1.5 text-sm font-mono">
                    <input type="number" name="iron" min="0" placeholder="Iron" class="rounded-md bg-gc-surface border border-gc-border px-2 py-1.5 text-sm font-mono">
                    <input type="number" name="crystal" min="0" placeholder="Crystal" class="rounded-md bg-gc-surface border border-gc-border px-2 py-1.5 text-sm font-mono">
                    <input type="number" name="gas" min="0" placeholder="Gas" class="rounded-md bg-gc-surface border border-gc-border px-2 py-1.5 text-sm font-mono">
                </div>
                <button type="submit" class="gc-btn-action text-gc-cyan border-gc-cyan/30">{{ __('Grant') }}</button>
            </form>

            <div class="space-y-2">
                <form method="POST" action="{{ route('admin.players.reset-resources', $player) }}">
                    @csrf
                    <button type="submit" class="gc-btn-action w-full text-left">{{ __('Reset resources to starter defaults') }}</button>
                </form>
                <form method="POST" action="{{ route('admin.players.repair-ships', $player) }}">
                    @csrf
                    <button type="submit" class="gc-btn-action w-full text-left">{{ __('Repair all ships') }}</button>
                </form>
                <form method="POST" action="{{ route('admin.players.clear-missions', $player) }}">
                    @csrf
                    <button type="submit" class="gc-btn-action w-full text-left">{{ __('Clear active mission runs (mark failed)') }}</button>
                </form>
                <form method="POST" action="{{ route('admin.players.move-sector', $player) }}" class="flex gap-2 items-end">
                    @csrf
                    <div class="flex-1">
                        <label class="font-mono text-xs text-gc-muted block mb-1">{{ __('Move to sector') }}</label>
                        <select name="sector_id" class="w-full rounded-md bg-gc-surface border border-gc-border px-2 py-2 text-sm font-mono">
                            @foreach ($sectors as $sector)
                                <option value="{{ $sector->id }}">{{ $sector->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="gc-btn-action shrink-0 text-gc-cyan">{{ __('Move') }}</button>
                </form>
            </div>
        </section>

        <section class="gc-panel p-4">
            <h2 class="gc-section-title">{{ __('Player event log') }}</h2>
            <ul class="space-y-1 max-h-48 overflow-y-auto">
                @foreach ($player->eventLogs as $event)
                    <li class="gc-log-entry text-[11px]">
                        <span class="text-gc-cyan/70">{{ $event->happened_at->format('H:i') }}</span>
                        [{{ $event->category }}] {{ $event->title }}
                    </li>
                @endforeach
            </ul>
        </section>
    </div>
</x-admin-layout>
