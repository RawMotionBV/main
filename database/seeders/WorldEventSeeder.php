<?php

namespace Database\Seeders;

use App\Enums\WorldEventScope;
use App\Enums\WorldEventType;
use App\Models\WorldEvent;
use Illuminate\Database\Seeder;

class WorldEventSeeder extends Seeder
{
    public function run(): void
    {
        $events = [
            [
                'slug' => 'solar-storm-warning',
                'title' => 'Solar storm warning',
                'description' => 'Magnetosphere sensors predict a Class-2 flare across inner lanes. Mining rigs may underperform until the wave passes.',
                'event_type' => WorldEventType::MiningModifier,
                'scope' => WorldEventScope::Sector,
                'weight' => 12,
                'effect' => ['mining_percent' => -10],
                'duration_hours' => 12,
            ],
            [
                'slug' => 'pirate-activity-surge',
                'title' => 'Pirate activity surge',
                'description' => 'Raiders are probing freight corridors. Contract risk is elevated — commanders should brief crews before launch.',
                'event_type' => WorldEventType::MissionRisk,
                'scope' => WorldEventScope::Global,
                'weight' => 10,
                'effect' => ['mission_success_delta' => -8],
                'duration_hours' => 18,
            ],
            [
                'slug' => 'trade-corridor-disruption',
                'title' => 'Trade corridor disruption',
                'description' => 'Debris from a broken convoy is clogging a major lane. Jump plotting may face delays — verify travel windows.',
                'event_type' => WorldEventType::TravelWarning,
                'scope' => WorldEventScope::Global,
                'weight' => 8,
                'effect' => [],
                'duration_hours' => 8,
            ],
            [
                'slug' => 'diplomatic-envoy',
                'title' => 'Diplomatic envoy arrival',
                'description' => 'A neutral envoy requests an audience. Local factions are watching how commanders respond.',
                'event_type' => WorldEventType::Choice,
                'scope' => WorldEventScope::Faction,
                'weight' => 6,
                'requires_choice' => true,
                'effect' => [],
                'choices' => [
                    [
                        'key' => 'support',
                        'label' => 'Extend courtesy',
                        'detail' => 'Host the envoy — modest goodwill with local powers.',
                        'effect' => ['reputation_delta' => 5, 'credits' => -15],
                    ],
                    [
                        'key' => 'ignore',
                        'label' => 'Decline meeting',
                        'detail' => 'Focus on fleet ops; diplomats note your distance.',
                        'effect' => ['reputation_delta' => -3],
                    ],
                ],
                'duration_hours' => 48,
            ],
            [
                'slug' => 'deep-space-signal',
                'title' => 'Deep space signal',
                'description' => 'An encrypted burst echoed from the rim. Science teams request resources to decode it — or you can stay on mission focus.',
                'event_type' => WorldEventType::Choice,
                'scope' => WorldEventScope::Global,
                'weight' => 7,
                'requires_choice' => true,
                'effect' => [],
                'choices' => [
                    [
                        'key' => 'investigate',
                        'label' => 'Fund investigation',
                        'detail' => 'Spend credits; analysts may recover useful data.',
                        'effect' => ['credits' => -20, 'iron' => 10, 'crystal' => 5],
                    ],
                    [
                        'key' => 'ignore',
                        'label' => 'Stay on mission',
                        'detail' => 'No spend; signal logged for later.',
                        'effect' => [],
                    ],
                ],
                'duration_hours' => 36,
            ],
            [
                'slug' => 'mining-yield-anomaly',
                'title' => 'Mining yield anomaly',
                'description' => 'Spectrometry reports unstable but rich pockets in nearby rock. Extraction teams report improved yields for a short window.',
                'event_type' => WorldEventType::MiningModifier,
                'scope' => WorldEventScope::Sector,
                'weight' => 11,
                'effect' => ['mining_percent' => 15],
                'duration_hours' => 10,
            ],
        ];

        foreach ($events as $event) {
            WorldEvent::query()->updateOrCreate(
                ['slug' => $event['slug']],
                $event,
            );
        }
    }
}
