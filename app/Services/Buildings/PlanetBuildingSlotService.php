<?php

namespace App\Services\Buildings;

use App\Enums\PlanetBuildingSlotState;
use App\Models\PlanetBuildingSlot;
use App\Models\RoundPlanetAssignment;
use App\Services\Balance\GameBalanceService;
use Illuminate\Support\Carbon;

class PlanetBuildingSlotService
{
    public function __construct(
        private readonly GameBalanceService $gameBalance,
    ) {}

    /**
     * @return list<PlanetBuildingSlot>
     */
    public function ensureSlots(RoundPlanetAssignment $assignment): array
    {
        $existing = $assignment->buildingSlots()->orderBy('slot_index')->get();
        if ($existing->isNotEmpty()) {
            return $existing->all();
        }

        $defaults = $this->gameBalance->get('planet_slot_defaults', [
            'unlocked' => 4,
            'locked' => 2,
        ]);

        if (! is_array($defaults)) {
            $defaults = ['unlocked' => 4, 'locked' => 2];
        }

        $unlocked = max(0, (int) ($defaults['unlocked'] ?? 4));
        $locked = max(0, (int) ($defaults['locked'] ?? 2));
        $total = $unlocked + $locked;
        $now = now();

        $slots = [];
        for ($index = 0; $index < $total; $index++) {
            $isUnlocked = $index < $unlocked;
            $slots[] = PlanetBuildingSlot::query()->create([
                'round_planet_assignment_id' => $assignment->id,
                'planet_id' => $assignment->planet_id,
                'slot_index' => $index,
                'state' => $isUnlocked ? PlanetBuildingSlotState::Empty : PlanetBuildingSlotState::Locked,
                'unlocked_at' => $isUnlocked ? $now : null,
            ]);
        }

        return $slots;
    }
}
