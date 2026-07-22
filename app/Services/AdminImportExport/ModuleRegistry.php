<?php

namespace App\Services\AdminImportExport;

use App\Enums\MissionRiskLevel;
use App\Enums\SectorDangerLevel;
use App\Enums\SectorResourceFocus;
use App\Enums\WorldEventScope;
use App\Enums\WorldEventType;
use App\Models\Encounter;
use App\Models\Faction;
use App\Models\GameRound;
use App\Models\GameSetting;
use App\Models\MiningAction;
use App\Models\Mission;
use App\Models\Sector;
use App\Models\ShipTemplate;
use App\Models\WorldEvent;
use App\Support\AdminPermission;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Registry of admin CSV import/export modules.
 */
final class ModuleRegistry
{
    /**
     * @return array<string, array<string, mixed>>
     */
    public static function definitions(): array
    {
        return [
            'missions' => self::missions(),
            'factions' => self::factions(),
            'sectors' => self::sectors(),
            'mines' => self::mines(),
            'ship-templates' => self::shipTemplates(),
            'world-events' => self::worldEvents(),
            'encounters' => self::encounters(),
            'game-settings' => self::gameSettings(),
            'game-rounds' => self::gameRounds(),
        ];
    }

    public static function get(string $key): ?array
    {
        return self::definitions()[$key] ?? null;
    }

    /**
     * @return list<string>
     */
    public static function keys(): array
    {
        return array_keys(self::definitions());
    }

    /**
     * @return array<string, mixed>
     */
    private static function missions(): array
    {
        return [
            'label' => 'Missions',
            'permission' => AdminPermission::MISSIONS_MANAGE,
            'model' => Mission::class,
            'filename' => 'galactic-missions',
            'match' => ['id', 'title'],
            'columns' => [
                'id', 'title', 'description', 'duration_minutes',
                'reward_credits', 'reward_iron', 'reward_crystal', 'reward_gas',
                'risk_level', 'is_active',
            ],
            'required' => ['title', 'description', 'duration_minutes', 'risk_level'],
            'export' => fn (Mission $m) => [
                $m->id,
                $m->title,
                $m->description,
                $m->duration_minutes,
                $m->reward_credits,
                $m->reward_iron,
                $m->reward_crystal,
                $m->reward_gas,
                $m->risk_level->value,
                $m->is_active ? '1' : '0',
            ],
            'import' => function (array $row): array {
                return [
                    'title' => $row['title'],
                    'description' => $row['description'],
                    'duration_minutes' => (int) $row['duration_minutes'],
                    'reward_credits' => (int) ($row['reward_credits'] ?? 0),
                    'reward_iron' => (int) ($row['reward_iron'] ?? 0),
                    'reward_crystal' => (int) ($row['reward_crystal'] ?? 0),
                    'reward_gas' => (int) ($row['reward_gas'] ?? 0),
                    'risk_level' => MissionRiskLevel::from($row['risk_level']),
                    'is_active' => Csv::boolValue($row['is_active'] ?? '1'),
                ];
            },
            'rules' => fn (array $row) => [
                'title' => ['required', 'string', 'max:255'],
                'description' => ['required', 'string'],
                'duration_minutes' => ['required', 'integer', 'min:1', 'max:10080'],
                'reward_credits' => ['nullable', 'integer', 'min:0'],
                'reward_iron' => ['nullable', 'integer', 'min:0'],
                'reward_crystal' => ['nullable', 'integer', 'min:0'],
                'reward_gas' => ['nullable', 'integer', 'min:0'],
                'risk_level' => ['required', Rule::enum(MissionRiskLevel::class)],
                'is_active' => ['nullable', 'string'],
            ],
            'resolve' => function (array $row): ?Mission {
                if (! empty($row['id'])) {
                    $byId = Mission::query()->find($row['id']);
                    if ($byId) {
                        return $byId;
                    }
                }

                return Mission::query()->where('title', $row['title'])->first();
            },
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function factions(): array
    {
        return [
            'label' => 'Factions',
            'permission' => AdminPermission::FACTIONS_MANAGE,
            'model' => Faction::class,
            'filename' => 'galactic-factions',
            'match' => ['id', 'slug'],
            'columns' => [
                'id', 'name', 'slug', 'description', 'doctrine',
                'home_sector_slug', 'is_playable', 'is_active',
            ],
            'required' => ['name', 'slug', 'description', 'doctrine'],
            'export' => fn (Faction $f) => [
                $f->id,
                $f->name,
                $f->slug,
                $f->description,
                $f->doctrine,
                $f->homeSector?->slug ?? '',
                $f->is_playable ? '1' : '0',
                $f->is_active ? '1' : '0',
            ],
            'import' => function (array $row): array {
                $sectorId = null;
                if (! empty($row['home_sector_slug'])) {
                    $sectorId = Sector::query()->where('slug', $row['home_sector_slug'])->value('id');
                }

                return [
                    'name' => $row['name'],
                    'slug' => $row['slug'],
                    'description' => $row['description'],
                    'doctrine' => $row['doctrine'],
                    'home_sector_id' => $sectorId,
                    'is_playable' => Csv::boolValue($row['is_playable'] ?? '0'),
                    'is_active' => Csv::boolValue($row['is_active'] ?? '1'),
                ];
            },
            'rules' => fn (array $row) => [
                'name' => ['required', 'string', 'max:255'],
                'slug' => ['required', 'string', 'max:255', 'alpha_dash'],
                'description' => ['required', 'string'],
                'doctrine' => ['required', 'string', 'max:255'],
                'home_sector_slug' => ['nullable', 'string'],
                'is_playable' => ['nullable', 'string'],
                'is_active' => ['nullable', 'string'],
            ],
            'resolve' => function (array $row): ?Faction {
                if (! empty($row['id'])) {
                    $byId = Faction::query()->find($row['id']);
                    if ($byId) {
                        return $byId;
                    }
                }

                return Faction::query()->where('slug', $row['slug'])->first();
            },
            'after_validate' => function (array $row, array &$errors): void {
                if (! empty($row['home_sector_slug']) && ! Sector::query()->where('slug', $row['home_sector_slug'])->exists()) {
                    $errors[] = __('Unknown home_sector_slug: :slug', ['slug' => $row['home_sector_slug']]);
                }
            },
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function sectors(): array
    {
        return [
            'label' => 'Sectors',
            'permission' => AdminPermission::SECTORS_MANAGE,
            'model' => Sector::class,
            'filename' => 'galactic-sectors',
            'match' => ['id', 'slug'],
            'columns' => [
                'id', 'name', 'slug', 'description', 'danger_level', 'resource_focus',
                'min_commander_level', 'controlling_faction_slug', 'is_starting_sector', 'is_active',
            ],
            'required' => ['name', 'slug', 'description', 'danger_level', 'resource_focus'],
            'export' => fn (Sector $s) => [
                $s->id,
                $s->name,
                $s->slug,
                $s->description,
                $s->danger_level->value,
                $s->resource_focus->value,
                $s->min_commander_level,
                $s->controllingFaction?->slug ?? '',
                $s->is_starting_sector ? '1' : '0',
                $s->is_active ? '1' : '0',
            ],
            'import' => function (array $row): array {
                $factionId = null;
                if (! empty($row['controlling_faction_slug'])) {
                    $factionId = Faction::query()->where('slug', $row['controlling_faction_slug'])->value('id');
                }

                return [
                    'name' => $row['name'],
                    'slug' => $row['slug'],
                    'description' => $row['description'],
                    'danger_level' => SectorDangerLevel::from($row['danger_level']),
                    'resource_focus' => SectorResourceFocus::from($row['resource_focus']),
                    'min_commander_level' => (int) ($row['min_commander_level'] ?? 1),
                    'controlling_faction_id' => $factionId,
                    'is_starting_sector' => Csv::boolValue($row['is_starting_sector'] ?? '0'),
                    'is_active' => Csv::boolValue($row['is_active'] ?? '1'),
                ];
            },
            'rules' => fn (array $row) => [
                'name' => ['required', 'string', 'max:255'],
                'slug' => ['required', 'string', 'max:255', 'alpha_dash'],
                'description' => ['required', 'string'],
                'danger_level' => ['required', Rule::enum(SectorDangerLevel::class)],
                'resource_focus' => ['required', Rule::enum(SectorResourceFocus::class)],
                'min_commander_level' => ['nullable', 'integer', 'min:1', 'max:99'],
                'controlling_faction_slug' => ['nullable', 'string'],
                'is_starting_sector' => ['nullable', 'string'],
                'is_active' => ['nullable', 'string'],
            ],
            'resolve' => function (array $row): ?Sector {
                if (! empty($row['id'])) {
                    $byId = Sector::query()->find($row['id']);
                    if ($byId) {
                        return $byId;
                    }
                }

                return Sector::query()->where('slug', $row['slug'])->first();
            },
            'after_validate' => function (array $row, array &$errors): void {
                if (! empty($row['controlling_faction_slug']) && ! Faction::query()->where('slug', $row['controlling_faction_slug'])->exists()) {
                    $errors[] = __('Unknown controlling_faction_slug: :slug', ['slug' => $row['controlling_faction_slug']]);
                }
            },
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function mines(): array
    {
        return [
            'label' => 'Mining operations',
            'permission' => AdminPermission::MINES_MANAGE,
            'model' => MiningAction::class,
            'filename' => 'galactic-mines',
            'match' => ['id', 'key'],
            'columns' => [
                'id', 'key', 'title', 'detail', 'resource_output_type', 'production_amount',
                'cooldown_minutes', 'build_duration_minutes', 'research_duration_minutes',
                'upgrade_duration_minutes', 'unlock_commander_level', 'sort_order',
                'rewards_json', 'costs_json', 'is_active',
            ],
            'required' => ['key', 'title', 'detail'],
            'export' => fn (MiningAction $m) => [
                $m->id,
                $m->key,
                $m->title,
                $m->detail,
                $m->resource_output_type ?? '',
                $m->production_amount,
                $m->cooldown_minutes,
                $m->build_duration_minutes,
                $m->research_duration_minutes,
                $m->upgrade_duration_minutes,
                $m->unlock_commander_level,
                $m->sort_order,
                json_encode($m->rewards ?? [], JSON_UNESCAPED_UNICODE),
                json_encode($m->costs ?? [], JSON_UNESCAPED_UNICODE),
                $m->is_active ? '1' : '0',
            ],
            'import' => function (array $row): array {
                return [
                    'key' => $row['key'],
                    'title' => $row['title'],
                    'detail' => $row['detail'],
                    'resource_output_type' => $row['resource_output_type'] ?: null,
                    'production_amount' => (int) ($row['production_amount'] ?? 0),
                    'cooldown_minutes' => (int) ($row['cooldown_minutes'] ?? 5),
                    'build_duration_minutes' => (int) ($row['build_duration_minutes'] ?? 0),
                    'research_duration_minutes' => (int) ($row['research_duration_minutes'] ?? 0),
                    'upgrade_duration_minutes' => (int) ($row['upgrade_duration_minutes'] ?? 0),
                    'unlock_commander_level' => (int) ($row['unlock_commander_level'] ?? 1),
                    'sort_order' => (int) ($row['sort_order'] ?? 0),
                    'rewards' => json_decode($row['rewards_json'] ?: '{}', true) ?: [],
                    'costs' => json_decode($row['costs_json'] ?: '{}', true) ?: [],
                    'is_active' => Csv::boolValue($row['is_active'] ?? '1'),
                ];
            },
            'rules' => fn (array $row) => [
                'key' => ['required', 'string', 'max:64', 'alpha_dash'],
                'title' => ['required', 'string', 'max:255'],
                'detail' => ['required', 'string'],
                'rewards_json' => ['nullable', 'string'],
                'costs_json' => ['nullable', 'string'],
            ],
            'resolve' => function (array $row): ?MiningAction {
                if (! empty($row['id'])) {
                    $byId = MiningAction::query()->find($row['id']);
                    if ($byId) {
                        return $byId;
                    }
                }

                return MiningAction::query()->where('key', $row['key'])->first();
            },
            'after_validate' => function (array $row, array &$errors): void {
                foreach (['rewards_json' => 'object', 'costs_json' => 'object'] as $field => $type) {
                    if (($row[$field] ?? '') === '') {
                        continue;
                    }
                    $decoded = json_decode($row[$field], true);
                    if (! is_array($decoded)) {
                        $errors[] = __(':field must be valid JSON', ['field' => $field]);
                    }
                }
            },
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function shipTemplates(): array
    {
        return [
            'label' => 'Ship templates',
            'permission' => AdminPermission::SHIPS_MANAGE,
            'model' => ShipTemplate::class,
            'filename' => 'galactic-ship-templates',
            'match' => ['id', 'ship_class'],
            'columns' => [
                'id', 'name', 'ship_class', 'max_health', 'attack', 'defense', 'speed',
                'repair_cost_credits', 'build_duration_minutes', 'research_duration_minutes', 'is_active',
            ],
            'required' => ['name', 'ship_class'],
            'export' => fn (ShipTemplate $t) => [
                $t->id, $t->name, $t->ship_class, $t->max_health, $t->attack, $t->defense, $t->speed,
                $t->repair_cost_credits, $t->build_duration_minutes, $t->research_duration_minutes,
                $t->is_active ? '1' : '0',
            ],
            'import' => fn (array $row) => [
                'name' => $row['name'],
                'ship_class' => $row['ship_class'],
                'max_health' => (int) ($row['max_health'] ?? 100),
                'attack' => (int) ($row['attack'] ?? 10),
                'defense' => (int) ($row['defense'] ?? 10),
                'speed' => (int) ($row['speed'] ?? 10),
                'repair_cost_credits' => (int) ($row['repair_cost_credits'] ?? 100),
                'build_duration_minutes' => (int) ($row['build_duration_minutes'] ?? 0),
                'research_duration_minutes' => (int) ($row['research_duration_minutes'] ?? 0),
                'is_active' => Csv::boolValue($row['is_active'] ?? '1'),
            ],
            'rules' => fn (array $row) => [
                'name' => ['required', 'string', 'max:255'],
                'ship_class' => ['required', 'string', 'max:255'],
            ],
            'resolve' => function (array $row): ?ShipTemplate {
                if (! empty($row['id'])) {
                    $byId = ShipTemplate::query()->find($row['id']);
                    if ($byId) {
                        return $byId;
                    }
                }

                return ShipTemplate::query()->where('ship_class', $row['ship_class'])->first();
            },
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function worldEvents(): array
    {
        return [
            'label' => 'World events',
            'permission' => AdminPermission::WORLD_EVENTS_MANAGE,
            'model' => WorldEvent::class,
            'filename' => 'galactic-world-events',
            'match' => ['id', 'slug'],
            'columns' => [
                'id', 'slug', 'title', 'description', 'event_type', 'scope', 'weight',
                'duration_hours', 'requires_choice', 'effect_json', 'choices_json', 'is_active',
            ],
            'required' => ['slug', 'title', 'description', 'event_type', 'scope'],
            'export' => fn (WorldEvent $e) => [
                $e->id, $e->slug, $e->title, $e->description,
                $e->event_type->value, $e->scope->value, $e->weight, $e->duration_hours,
                $e->requires_choice ? '1' : '0',
                json_encode($e->effect ?? [], JSON_UNESCAPED_UNICODE),
                json_encode($e->choices ?? [], JSON_UNESCAPED_UNICODE),
                $e->is_active ? '1' : '0',
            ],
            'import' => fn (array $row) => [
                'slug' => $row['slug'],
                'title' => $row['title'],
                'description' => $row['description'],
                'event_type' => WorldEventType::from($row['event_type']),
                'scope' => WorldEventScope::from($row['scope']),
                'weight' => (int) ($row['weight'] ?? 10),
                'duration_hours' => (int) ($row['duration_hours'] ?? 24),
                'requires_choice' => Csv::boolValue($row['requires_choice'] ?? '0'),
                'effect' => json_decode($row['effect_json'] ?: '{}', true) ?: [],
                'choices' => json_decode($row['choices_json'] ?: '[]', true) ?: [],
                'is_active' => Csv::boolValue($row['is_active'] ?? '1'),
            ],
            'rules' => fn (array $row) => [
                'slug' => ['required', 'string', 'max:255', 'alpha_dash'],
                'title' => ['required', 'string', 'max:255'],
                'description' => ['required', 'string'],
                'event_type' => ['required', Rule::enum(WorldEventType::class)],
                'scope' => ['required', Rule::enum(WorldEventScope::class)],
            ],
            'resolve' => function (array $row): ?WorldEvent {
                if (! empty($row['id'])) {
                    $byId = WorldEvent::query()->find($row['id']);
                    if ($byId) {
                        return $byId;
                    }
                }

                return WorldEvent::query()->where('slug', $row['slug'])->first();
            },
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function encounters(): array
    {
        return [
            'label' => 'Encounters',
            'permission' => AdminPermission::ENCOUNTERS_MANAGE,
            'model' => Encounter::class,
            'filename' => 'galactic-encounters',
            'match' => ['id', 'slug'],
            'columns' => [
                'id', 'title', 'slug', 'description', 'encounter_type', 'danger_level',
                'enemy_power_base', 'reward_credits', 'reward_iron', 'reward_crystal', 'reward_gas',
                'penalty_credits', 'is_active',
            ],
            'required' => ['title', 'slug', 'description', 'encounter_type', 'danger_level'],
            'export' => fn (Encounter $e) => [
                $e->id, $e->title, $e->slug, $e->description, $e->encounter_type,
                $e->danger_level->value, $e->enemy_power_base,
                $e->reward_credits, $e->reward_iron, $e->reward_crystal, $e->reward_gas,
                $e->penalty_credits, $e->is_active ? '1' : '0',
            ],
            'import' => fn (array $row) => [
                'title' => $row['title'],
                'slug' => $row['slug'],
                'description' => $row['description'],
                'encounter_type' => $row['encounter_type'],
                'danger_level' => SectorDangerLevel::from($row['danger_level']),
                'enemy_power_base' => (int) ($row['enemy_power_base'] ?? 0),
                'reward_credits' => (int) ($row['reward_credits'] ?? 0),
                'reward_iron' => (int) ($row['reward_iron'] ?? 0),
                'reward_crystal' => (int) ($row['reward_crystal'] ?? 0),
                'reward_gas' => (int) ($row['reward_gas'] ?? 0),
                'penalty_credits' => (int) ($row['penalty_credits'] ?? 0),
                'is_active' => Csv::boolValue($row['is_active'] ?? '1'),
            ],
            'rules' => fn (array $row) => [
                'title' => ['required', 'string', 'max:255'],
                'slug' => ['required', 'string', 'max:255', 'alpha_dash'],
                'description' => ['required', 'string'],
                'encounter_type' => ['required', 'string', 'max:64'],
                'danger_level' => ['required', Rule::enum(SectorDangerLevel::class)],
            ],
            'resolve' => function (array $row): ?Encounter {
                if (! empty($row['id'])) {
                    $byId = Encounter::query()->find($row['id']);
                    if ($byId) {
                        return $byId;
                    }
                }

                return Encounter::query()->where('slug', $row['slug'])->first();
            },
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function gameSettings(): array
    {
        return [
            'label' => 'Global settings',
            'permission' => AdminPermission::SETTINGS_MANAGE,
            'model' => GameSetting::class,
            'filename' => 'galactic-settings',
            'match' => ['key'],
            'columns' => ['key', 'group', 'label', 'description', 'value_type', 'value'],
            'required' => ['key', 'group', 'label', 'value_type', 'value'],
            'export' => fn (GameSetting $s) => [
                $s->key,
                $s->group,
                $s->label,
                $s->description ?? '',
                $s->value_type,
                (string) ($s->value['v'] ?? ''),
            ],
            'import' => function (array $row): array {
                $type = $row['value_type'];
                $raw = $row['value'];
                $value = match ($type) {
                    'boolean' => Csv::boolValue($raw),
                    'integer' => (int) $raw,
                    'float' => (float) $raw,
                    default => $raw,
                };

                return [
                    'key' => $row['key'],
                    'group' => $row['group'],
                    'label' => $row['label'],
                    'description' => $row['description'] ?: null,
                    'value_type' => $type,
                    'value' => ['v' => $value],
                ];
            },
            'rules' => fn (array $row) => [
                'key' => ['required', 'string', 'max:255'],
                'group' => ['required', 'string', 'max:64'],
                'label' => ['required', 'string', 'max:255'],
                'value_type' => ['required', 'in:integer,float,boolean,string'],
                'value' => ['required', 'string'],
            ],
            'resolve' => fn (array $row): ?GameSetting => GameSetting::query()->where('key', $row['key'])->first(),
            'after_import' => function (): void {
                \App\Support\GalacticSettings::forgetCache();
            },
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function gameRounds(): array
    {
        return [
            'label' => 'Game rounds',
            'permission' => AdminPermission::ROUNDS_MANAGE,
            'model' => GameRound::class,
            'filename' => 'galactic-game-rounds',
            'match' => ['id', 'name'],
            'columns' => [
                'id', 'name', 'start_at', 'end_at', 'duration_weeks', 'status', 'is_active', 'notes',
            ],
            'required' => ['name', 'start_at', 'duration_weeks'],
            'export' => fn (GameRound $r) => [
                $r->id,
                $r->name,
                $r->start_at?->toDateTimeString() ?? '',
                $r->end_at?->toDateTimeString() ?? '',
                $r->duration_weeks,
                $r->status,
                $r->is_active ? '1' : '0',
                $r->notes ?? '',
            ],
            'import' => function (array $row): array {
                $start = \Carbon\Carbon::parse($row['start_at']);
                $weeks = (int) $row['duration_weeks'];
                $end = ! empty($row['end_at'])
                    ? \Carbon\Carbon::parse($row['end_at'])
                    : $start->copy()->addWeeks($weeks);

                return [
                    'name' => $row['name'],
                    'start_at' => $start,
                    'end_at' => $end,
                    'duration_weeks' => $weeks,
                    'status' => $row['status'] ?? 'scheduled',
                    'is_active' => Csv::boolValue($row['is_active'] ?? '0'),
                    'notes' => $row['notes'] ?: null,
                ];
            },
            'rules' => fn (array $row) => [
                'name' => ['required', 'string', 'max:255'],
                'start_at' => ['required', 'string'],
                'duration_weeks' => ['required', 'integer', 'min:1', 'max:52'],
            ],
            'resolve' => function (array $row): ?GameRound {
                if (! empty($row['id'])) {
                    $byId = GameRound::query()->find($row['id']);
                    if ($byId) {
                        return $byId;
                    }
                }

                return GameRound::query()->where('name', $row['name'])->first();
            },
        ];
    }

    /**
     * @param  array<string, mixed>  $def
     */
    public static function validateRow(array $def, array $row): array
    {
        $errors = [];
        $rules = ($def['rules'])($row);
        $validator = Validator::make($row, $rules);
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $errors[] = $message;
            }
        }
        if (isset($def['after_validate'])) {
            ($def['after_validate'])($row, $errors);
        }

        return $errors;
    }

    /**
     * @param  array<string, mixed>  $def
     */
    public static function findExisting(array $def, array $row): ?Model
    {
        return ($def['resolve'])($row);
    }
}
