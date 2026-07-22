<?php

namespace App\Services;

use App\Exceptions\InsufficientResourcesException;
use App\Models\Faction;
use App\Models\GameRound;
use App\Models\PlayerProfile;
use App\Models\User;
use App\Services\Economy\ResourceLedgerService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DiplomacyService
{
    public function __construct(
        private FactionReputationService $reputationService,
        private ResourceLedgerService $resourceLedgerService,
    ) {}

    /**
     * @return list<array{
     *     key: string,
     *     label: string,
     *     detail: string,
     *     cost_credits: int,
     *     reputation_gain: int,
     *     available: bool,
     *     blocked_reason: string|null
     * }>
     */
    public function actionsFor(User $user, Faction $faction, int $reputationValue): array
    {
        $actions = [];
        $playableSlug = config('galactic.diplomacy.playable_faction_slug', 'terran-vanguard');

        foreach (config('galactic.diplomacy.actions', []) as $key => $definition) {
            $blockedReason = null;
            $available = true;

            if ($faction->slug === $playableSlug && ($definition['block_on_playable_faction'] ?? true)) {
                $available = false;
                $blockedReason = __('Home faction — relations are managed automatically.');
            }

            if ($available && isset($definition['requires_min_reputation']) && $reputationValue < $definition['requires_min_reputation']) {
                $available = false;
                $blockedReason = __('Requires better standing with this faction.');
            }

            if ($available && isset($definition['requires_max_reputation']) && $reputationValue > $definition['requires_max_reputation']) {
                $available = false;
                $blockedReason = __('This gesture is unnecessary at your current standing.');
            }

            $actions[] = [
                'key' => $key,
                'label' => $definition['label'],
                'detail' => $definition['detail'],
                'cost_credits' => (int) ($definition['cost_credits'] ?? 0),
                'reputation_gain' => (int) ($definition['reputation_gain'] ?? 0),
                'available' => $available,
                'blocked_reason' => $blockedReason,
            ];
        }

        return $actions;
    }

    /**
     * @throws ValidationException
     */
    public function execute(User $user, Faction $faction, string $actionKey): void
    {
        if (! $faction->is_active) {
            throw ValidationException::withMessages([
                'diplomacy' => __('This faction is not active in diplomacy channels.'),
            ]);
        }

        $definition = config("galactic.diplomacy.actions.{$actionKey}");

        if ($definition === null) {
            throw ValidationException::withMessages([
                'diplomacy' => __('Unknown diplomacy action.'),
            ]);
        }

        $profile = $user->playerProfile()->firstOrFail();

        if ($profile->diplomacy_available_at !== null && $profile->diplomacy_available_at->isFuture()) {
            throw ValidationException::withMessages([
                'diplomacy' => __('Diplomatic corps busy until :time UTC.', [
                    'time' => $profile->diplomacy_available_at->format('H:i'),
                ]),
            ]);
        }

        $record = $user->playerFactionReputations()
            ->where('faction_id', $faction->id)
            ->firstOrFail();

        $availableActions = $this->actionsFor($user, $faction, $record->reputation_value);
        $match = collect($availableActions)->firstWhere('key', $actionKey);

        if ($match === null || ! $match['available']) {
            throw ValidationException::withMessages([
                'diplomacy' => $match['blocked_reason'] ?? __('This action is not available.'),
            ]);
        }

        $cost = (int) ($definition['cost_credits'] ?? 0);
        $gain = (int) ($definition['reputation_gain'] ?? 0);

        DB::transaction(function () use ($user, $profile, $faction, $definition, $actionKey, $cost, $gain): void {
            /** @var PlayerProfile $lockedProfile */
            $lockedProfile = PlayerProfile::query()->whereKey($profile->id)->lockForUpdate()->firstOrFail();

            if ($lockedProfile->diplomacy_available_at !== null && $lockedProfile->diplomacy_available_at->isFuture()) {
                throw ValidationException::withMessages([
                    'diplomacy' => __('Diplomatic corps busy until :time UTC.', [
                        'time' => $lockedProfile->diplomacy_available_at->format('H:i'),
                    ]),
                ]);
            }

            if ($cost > 0) {
                try {
                    $this->resourceLedgerService->deduct($user, GameRound::active(), ['credits' => $cost]);
                } catch (InsufficientResourcesException) {
                    throw ValidationException::withMessages([
                        'diplomacy' => __('Insufficient credits for this diplomatic action.'),
                    ]);
                }
            }

            $cooldown = (int) config('galactic.diplomacy.cooldown_minutes', 10);
            $lockedProfile->update([
                'diplomacy_available_at' => now()->addMinutes($cooldown),
            ]);
        });

        $this->reputationService->adjust(
            $user,
            $faction,
            $gain,
            (string) $definition['log_title'],
            $this->buildLogBody($actionKey, $faction->name, $cost, $gain),
        );
    }

    private function buildLogBody(string $actionKey, string $factionName, int $cost, int $gain): string
    {
        return match ($actionKey) {
            'send_tribute' => sprintf(
                '%s received a tribute shipment worth %d CR. Relations improved by +%d.',
                $factionName,
                $cost,
                $gain,
            ),
            'open_channel' => sprintf(
                'A direct diplomatic channel with %s is now active. Relations improved by +%d.',
                $factionName,
                $gain,
            ),
            default => sprintf(
                'A goodwill package reached %s. Relations improved by +%d.',
                $factionName,
                $gain,
            ),
        };
    }
}
