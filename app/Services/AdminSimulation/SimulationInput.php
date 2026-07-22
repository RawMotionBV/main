<?php

namespace App\Services\AdminSimulation;

/**
 * Normalized simulation inputs (from HTTP request or preset).
 */
final class SimulationInput
{
    /**
     * @param  array{credits: int, iron: int, crystal: int, gas: int}  $startingResources
     */
    public function __construct(
        public string $presetKey,
        public int $horizonMinutes,
        public array $startingResources,
        public int $commanderLevel,
        public int $missionTimePercent,
        public int $miningTimePercent,
        public ?int $missionId,
        public string $mineKey,
        public float $missionRewardMultiplier,
        public float $mineOutputMultiplier,
        public float $mineCooldownMultiplier,
        public float $buildSpeedMultiplier,
        public float $researchSpeedMultiplier,
        public int $miningFocusBonusPercent,
        public int $shipBuildDurationMinutes,
        public bool $missionsAssumeSuccess,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $starter = config('galactic.starter_resources', []);

        return new self(
            presetKey: (string) ($data['preset'] ?? 'custom'),
            horizonMinutes: max(60, (int) ($data['horizon_minutes'] ?? 40320)),
            startingResources: [
                'credits' => (int) ($data['credits'] ?? $starter['credits'] ?? 0),
                'iron' => (int) ($data['iron'] ?? $starter['iron'] ?? 0),
                'crystal' => (int) ($data['crystal'] ?? $starter['crystal'] ?? 0),
                'gas' => (int) ($data['gas'] ?? $starter['gas'] ?? 0),
            ],
            commanderLevel: max(1, (int) ($data['commander_level'] ?? 1)),
            missionTimePercent: min(100, max(0, (int) ($data['mission_time_percent'] ?? 50))),
            miningTimePercent: min(100, max(0, (int) ($data['mining_time_percent'] ?? 50))),
            missionId: ! empty($data['mission_id']) ? (int) $data['mission_id'] : null,
            mineKey: (string) ($data['mine_key'] ?? 'iron_drone'),
            missionRewardMultiplier: max(0.1, (float) ($data['mission_reward_multiplier'] ?? 1)),
            mineOutputMultiplier: max(0.1, (float) ($data['mine_output_multiplier'] ?? 1)),
            mineCooldownMultiplier: max(0.1, (float) ($data['mine_cooldown_multiplier'] ?? 1)),
            buildSpeedMultiplier: max(0.1, (float) ($data['build_speed_multiplier'] ?? 1)),
            researchSpeedMultiplier: max(0.1, (float) ($data['research_speed_multiplier'] ?? 1)),
            miningFocusBonusPercent: (int) ($data['mining_focus_bonus_percent'] ?? 0),
            shipBuildDurationMinutes: max(1, (int) ($data['ship_build_duration_minutes'] ?? 120)),
            missionsAssumeSuccess: (bool) ($data['missions_assume_success'] ?? true),
        );
    }

    public function idleTimePercent(): int
    {
        return max(0, 100 - $this->missionTimePercent - $this->miningTimePercent);
    }
}
