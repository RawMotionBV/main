<?php

namespace App\Services;

use App\Models\EventLog;
use App\Models\Faction;
use App\Models\PlayerFactionReputation;
use App\Models\User;
use App\Support\FactionReputation;
use Illuminate\Support\Facades\DB;

class FactionReputationService
{
    public function ensureInitialized(User $user): void
    {
        $factions = Faction::query()->where('is_active', true)->get();

        if ($factions->isEmpty()) {
            return;
        }

        $playableSlug = config('galactic.diplomacy.playable_faction_slug', 'terran-vanguard');
        $playableBonus = (int) config('galactic.diplomacy.playable_starting_bonus', 25);
        $defaultRep = (int) config('galactic.diplomacy.default_reputation', 0);

        DB::transaction(function () use ($user, $factions, $playableSlug, $playableBonus, $defaultRep): void {
            $createdAny = false;

            foreach ($factions as $faction) {
                $existing = PlayerFactionReputation::query()
                    ->where('user_id', $user->id)
                    ->where('faction_id', $faction->id)
                    ->exists();

                if ($existing) {
                    continue;
                }

                $value = $faction->slug === $playableSlug
                    ? FactionReputation::clamp($defaultRep + $playableBonus)
                    : $defaultRep;

                PlayerFactionReputation::query()->create([
                    'user_id' => $user->id,
                    'faction_id' => $faction->id,
                    'reputation_value' => $value,
                ]);

                $createdAny = true;
            }

            if ($createdAny) {
                EventLog::query()->create([
                    'user_id' => $user->id,
                    'category' => 'diplomacy',
                    'title' => 'Diplomatic registry opened',
                    'body' => 'Faction attachés logged baseline relations for active powers in known space.',
                    'happened_at' => now(),
                ]);
            }
        });
    }

    public function adjust(User $user, Faction $faction, int $delta, string $logTitle, string $logBody): PlayerFactionReputation
    {
        return DB::transaction(function () use ($user, $faction, $delta, $logTitle, $logBody): PlayerFactionReputation {
            /** @var PlayerFactionReputation $record */
            $record = PlayerFactionReputation::query()
                ->where('user_id', $user->id)
                ->where('faction_id', $faction->id)
                ->lockForUpdate()
                ->firstOrFail();

            $previousStance = FactionReputation::stance($record->reputation_value);
            $newValue = FactionReputation::clamp($record->reputation_value + $delta);
            $record->update(['reputation_value' => $newValue]);
            $newStance = FactionReputation::stance($newValue);

            EventLog::query()->create([
                'user_id' => $user->id,
                'category' => 'diplomacy',
                'title' => $logTitle,
                'body' => $logBody,
                'happened_at' => now(),
            ]);

            if ($newStance !== $previousStance) {
                EventLog::query()->create([
                    'user_id' => $user->id,
                    'category' => 'diplomacy',
                    'title' => 'Stance shifted',
                    'body' => sprintf(
                        'Relations with %s are now %s (%+d reputation).',
                        $faction->name,
                        $newStance->value,
                        $delta,
                    ),
                    'happened_at' => now(),
                ]);
            }

            return $record->refresh();
        });
    }
}
