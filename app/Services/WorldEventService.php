<?php

namespace App\Services;

use App\Enums\PlayerWorldEventStatus;
use App\Models\EventLog;
use App\Models\PlayerResource;
use App\Models\PlayerWorldEvent;
use App\Models\User;
use App\Models\WorldEvent;
use App\Support\GalacticSettings;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WorldEventService
{
    public function __construct(
        private FactionReputationService $factionReputationService,
    ) {}

    /**
     * @return array{processed: int, skipped: int, errors: int}
     */
    public function expireDueInstances(): array
    {
        $expired = PlayerWorldEvent::query()
            ->where('status', PlayerWorldEventStatus::Active)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->update(['status' => PlayerWorldEventStatus::Expired]);

        return ['processed' => $expired, 'skipped' => 0, 'errors' => 0];
    }

    /**
     * @return array{processed: int, skipped: int, errors: int}
     */
    public function generateForEligiblePlayers(): array
    {
        $processed = 0;
        $skipped = 0;
        $errors = 0;

        $chance = (int) GalacticSettings::get('world_events.tick_assign_chance_percent', 4);
        $minHours = (int) GalacticSettings::get('world_events.min_hours_between', 8);
        $maxActive = (int) GalacticSettings::get('world_events.max_active_per_player', 2);

        User::query()
            ->whereHas('playerProfile')
            ->orderBy('id')
            ->chunkById(50, function ($users) use ($chance, $minHours, $maxActive, &$processed, &$skipped, &$errors): void {
                foreach ($users as $user) {
                    try {
                        if ($this->tryAssignRandomEvent($user, $chance, $minHours, $maxActive)) {
                            $processed++;
                        } else {
                            $skipped++;
                        }
                    } catch (\Throwable) {
                        $errors++;
                    }
                }
            });

        return compact('processed', 'skipped', 'errors');
    }

    /**
     * @return array{
     *     active: \Illuminate\Support\Collection<int, PlayerWorldEvent>,
     *     recent: \Illuminate\Support\Collection<int, PlayerWorldEvent>
     * }
     */
    public function briefingFor(User $user): array
    {
        $active = $user->playerWorldEvents()
            ->with('worldEvent')
            ->whereIn('status', [PlayerWorldEventStatus::Active, PlayerWorldEventStatus::Read])
            ->where(function ($query): void {
                $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->orderByDesc('delivered_at')
            ->limit(5)
            ->get();

        $recent = $user->playerWorldEvents()
            ->whereIn('status', [PlayerWorldEventStatus::Resolved, PlayerWorldEventStatus::Expired])
            ->orderByDesc('delivered_at')
            ->limit(5)
            ->get();

        return [
            'active' => $active,
            'recent' => $recent,
        ];
    }

    public function markRead(User $user, PlayerWorldEvent $instance): void
    {
        $this->assertOwner($user, $instance);

        if ($instance->worldEvent?->requires_choice && $instance->choice_key === null) {
            throw ValidationException::withMessages([
                'briefing' => __('This briefing requires a command decision first.'),
            ]);
        }

        if ($instance->status !== PlayerWorldEventStatus::Active) {
            return;
        }

        $instance->update([
            'status' => PlayerWorldEventStatus::Read,
            'read_at' => now(),
        ]);
    }

    /**
     * @throws ValidationException
     */
    public function resolveChoice(User $user, PlayerWorldEvent $instance, string $choiceKey): void
    {
        $this->assertOwner($user, $instance);

        $definition = $instance->worldEvent;

        if ($definition === null || ! $definition->requires_choice) {
            throw ValidationException::withMessages([
                'briefing' => __('This briefing has no decisions.'),
            ]);
        }

        if ($instance->status !== PlayerWorldEventStatus::Active) {
            throw ValidationException::withMessages([
                'briefing' => __('This briefing is no longer active.'),
            ]);
        }

        $choices = collect($definition->choices ?? []);
        $choice = $choices->firstWhere('key', $choiceKey);

        if ($choice === null) {
            throw ValidationException::withMessages([
                'briefing' => __('Unknown command option.'),
            ]);
        }

        DB::transaction(function () use ($user, $instance, $choice, $choiceKey, $definition): void {
            $effect = $choice['effect'] ?? [];

            $resources = PlayerResource::query()
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if ($resources !== null) {
                foreach (['credits', 'iron', 'crystal', 'gas'] as $field) {
                    if (! isset($effect[$field])) {
                        continue;
                    }
                    $delta = (int) $effect[$field];
                    if ($delta >= 0) {
                        $resources->increment($field, $delta);
                    } else {
                        $deduct = min(abs($delta), (int) $resources->{$field});
                        if ($deduct > 0) {
                            $resources->decrement($field, $deduct);
                        }
                    }
                }
            }

            if (! empty($effect['reputation_delta'])) {
                $profile = $user->playerProfile()->with('currentSector.controllingFaction')->first();
                $faction = $profile?->currentSector?->controllingFaction;
                if ($faction !== null) {
                    $this->factionReputationService->ensureInitialized($user);
                    $this->factionReputationService->adjust(
                        $user,
                        $faction,
                        (int) $effect['reputation_delta'],
                        'Briefing decision noted',
                        sprintf('Your response to “%s” shifted local standing by %+d.', $definition->title, (int) $effect['reputation_delta']),
                    );
                }
            }

            $instance->update([
                'choice_key' => $choiceKey,
                'status' => PlayerWorldEventStatus::Resolved,
                'resolved_at' => now(),
                'read_at' => now(),
            ]);

            EventLog::query()->create([
                'user_id' => $user->id,
                'category' => 'retention',
                'title' => 'Briefing decision logged',
                'body' => sprintf('%s — option: %s.', $instance->title, $choice['label'] ?? $choiceKey),
                'happened_at' => now(),
            ]);
        });
    }

    private function tryAssignRandomEvent(User $user, int $chancePercent, int $minHours, int $maxActive): bool
    {
        $activeCount = $user->playerWorldEvents()
            ->where('status', PlayerWorldEventStatus::Active)
            ->where(function ($query): void {
                $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->count();

        if ($activeCount >= $maxActive) {
            return false;
        }

        $lastDelivered = $user->playerWorldEvents()->max('delivered_at');

        if ($lastDelivered !== null && now()->diffInHours(\Illuminate\Support\Carbon::parse($lastDelivered)) < $minHours) {
            return false;
        }

        if (random_int(1, 100) > $chancePercent) {
            return false;
        }

        $candidates = $this->weightedCandidatesFor($user);

        if ($candidates->isEmpty()) {
            return false;
        }

        /** @var WorldEvent $picked */
        $picked = $this->pickWeighted($candidates);

        $this->deliverTo($user, $picked);

        return true;
    }

    /**
     * @return Collection<int, WorldEvent>
     */
    private function weightedCandidatesFor(User $user): Collection
    {
        $profile = $user->playerProfile;

        return WorldEvent::query()
            ->where('is_active', true)
            ->get()
            ->filter(function (WorldEvent $event) use ($user, $profile): bool {
                $recentSlug = $user->playerWorldEvents()
                    ->where('world_event_id', $event->id)
                    ->where('delivered_at', '>=', now()->subDays(3))
                    ->exists();

                return ! $recentSlug;
            });
    }

    /**
     * @param  Collection<int, WorldEvent>  $events
     */
    private function pickWeighted(Collection $events): WorldEvent
    {
        $total = $events->sum('weight');
        $roll = random_int(1, max(1, $total));
        $cursor = 0;

        foreach ($events as $event) {
            $cursor += $event->weight;
            if ($roll <= $cursor) {
                return $event;
            }
        }

        return $events->first();
    }

    private function deliverTo(User $user, WorldEvent $event): PlayerWorldEvent
    {
        $profile = $user->playerProfile;
        $description = $this->personalizeDescription($event->description, $profile?->currentSector?->name, $profile?->faction_name);

        $expiresAt = $event->duration_hours > 0
            ? now()->addHours($event->duration_hours)
            : null;

        $instance = PlayerWorldEvent::query()->create([
            'user_id' => $user->id,
            'world_event_id' => $event->id,
            'title' => $event->title,
            'description' => $description,
            'event_type' => $event->event_type,
            'status' => PlayerWorldEventStatus::Active,
            'effect' => $event->effect,
            'delivered_at' => now(),
            'expires_at' => $expiresAt,
        ]);

        EventLog::query()->create([
            'user_id' => $user->id,
            'category' => 'retention',
            'title' => 'Command briefing received',
            'body' => sprintf('%s — %s', $event->title, str($description)->limit(120)),
            'happened_at' => now(),
        ]);

        return $instance;
    }

    /**
     * Dev / QA: deliver a random active world event to a player (bypasses tick RNG).
     */
    public function forceDeliverRandom(User $user): ?PlayerWorldEvent
    {
        $candidates = WorldEvent::query()->where('is_active', true)->get();

        if ($candidates->isEmpty()) {
            return null;
        }

        $picked = $this->pickWeighted($candidates);

        return $this->deliverTo($user, $picked);
    }

    private function personalizeDescription(string $text, ?string $sector, ?string $faction): string
    {
        return str_replace(
            [':sector', ':faction'],
            [$sector ?? __('your sector'), $faction ?? __('your command')],
            $text,
        );
    }

    private function assertOwner(User $user, PlayerWorldEvent $instance): void
    {
        if ($instance->user_id !== $user->id) {
            abort(403);
        }
    }
}
