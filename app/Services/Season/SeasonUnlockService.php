<?php

namespace App\Services\Season;

use App\Enums\SeasonEntityType;
use App\Models\GameRound;
use App\Models\PlayerSeasonUnlock;
use App\Models\SeasonUnlockNode;
use App\Models\SeasonUnlockTree;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

final class SeasonUnlockService
{
    /**
     * If no active node gates this entity, access is allowed (backward compatible).
     */
    public function canUseEntity(User $user, GameRound $round, SeasonEntityType $type, ?int $entityId = null): bool
    {
        $gates = SeasonUnlockNode::query()
            ->where('is_active', true)
            ->where('linked_entity_type', $type->value)
            ->when($entityId !== null, fn ($q) => $q->where('linked_entity_id', $entityId))
            ->get();

        if ($gates->isEmpty()) {
            return true;
        }

        foreach ($gates as $node) {
            if ($this->isNodeUnlocked($user, $round, $node)) {
                return true;
            }
        }

        return false;
    }

    public function assertCanUseEntity(User $user, GameRound $round, SeasonEntityType $type, ?int $entityId, string $field = 'unlock'): void
    {
        if ($this->canUseEntity($user, $round, $type, $entityId)) {
            return;
        }

        throw ValidationException::withMessages([
            $field => __('This content is locked for the current season. Unlock it in the seasonal progression tree.'),
        ]);
    }

    public function isNodeUnlocked(User $user, GameRound $round, SeasonUnlockNode $node): bool
    {
        return PlayerSeasonUnlock::query()
            ->where('user_id', $user->id)
            ->where('game_round_id', $round->id)
            ->where('season_unlock_node_id', $node->id)
            ->exists();
    }

    /**
     * @return Collection<int, SeasonUnlockTree>
     */
    public function treesForPlayer(User $user, GameRound $round): Collection
    {
        $unlockedIds = PlayerSeasonUnlock::query()
            ->where('user_id', $user->id)
            ->where('game_round_id', $round->id)
            ->pluck('season_unlock_node_id')
            ->all();

        return SeasonUnlockTree::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->with(['nodes' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')])
            ->get()
            ->map(function (SeasonUnlockTree $tree) use ($unlockedIds): SeasonUnlockTree {
                $tree->setRelation(
                    'nodes',
                    $tree->nodes->map(function (SeasonUnlockNode $node) use ($unlockedIds): SeasonUnlockNode {
                        $node->setAttribute('player_unlocked', in_array($node->id, $unlockedIds, true));
                        $node->setAttribute('prerequisites_met', $this->parentsUnlocked($node, $unlockedIds));

                        return $node;
                    }),
                );

                return $tree;
            });
    }

    /**
     * @param  list<int>  $unlockedIds
     */
    private function parentsUnlocked(SeasonUnlockNode $node, array $unlockedIds): bool
    {
        if ($node->parent_id === null) {
            return true;
        }

        return in_array((int) $node->parent_id, $unlockedIds, true);
    }

    public function unlockNode(User $user, GameRound $round, SeasonUnlockNode $node): PlayerSeasonUnlock
    {
        if (! $node->is_active) {
            throw ValidationException::withMessages(['node' => __('This unlock node is inactive.')]);
        }

        if ($this->isNodeUnlocked($user, $round, $node)) {
            throw ValidationException::withMessages(['node' => __('Already unlocked.')]);
        }

        if ($node->parent_id !== null) {
            $parent = SeasonUnlockNode::query()->find($node->parent_id);
            if ($parent !== null && ! $this->isNodeUnlocked($user, $round, $parent)) {
                throw ValidationException::withMessages(['node' => __('Prerequisite nodes must be unlocked first.')]);
            }
        }

        return PlayerSeasonUnlock::query()->create([
            'user_id' => $user->id,
            'game_round_id' => $round->id,
            'season_unlock_node_id' => $node->id,
            'unlocked_at' => now(),
        ]);
    }
}
