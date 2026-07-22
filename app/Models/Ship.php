<?php

namespace App\Models;

use App\Enums\ShipStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class Ship extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'game_round_id',
        'planet_id',
        'fleet_id',
        'name',
        'ship_class',
        'status',
        'health',
        'attack',
        'defense',
        'speed',
        'repair_cost_credits',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ShipStatus::class,
            'health' => 'integer',
            'attack' => 'integer',
            'defense' => 'integer',
            'speed' => 'integer',
            'repair_cost_credits' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function fleet(): BelongsTo
    {
        return $this->belongsTo(Fleet::class);
    }

    public function planet(): BelongsTo
    {
        return $this->belongsTo(Planet::class);
    }

    public function gameRound(): BelongsTo
    {
        return $this->belongsTo(GameRound::class);
    }

    public function isInHangar(): bool
    {
        return $this->fleet_id === null;
    }

    /**
     * @param  Builder<Ship>  $query
     * @return Builder<Ship>
     */
    public function scopeInHangar(Builder $query, ?int $planetId = null): Builder
    {
        $query->whereNull('fleet_id');

        if ($planetId !== null) {
            $query->where('planet_id', $planetId);
        }

        return $query;
    }

    /**
     * @param  Builder<Ship>  $query
     * @return Builder<Ship>
     */
    public function scopeAssignable(Builder $query): Builder
    {
        return $query->where('status', ShipStatus::Idle);
    }

    /**
     * Maximum hull integrity for this ship class (used when restoring after repair).
     */
    public function fullHealth(): int
    {
        return self::maxHealthForClass($this->ship_class);
    }

    public static function maxHealthForClass(string $shipClass): int
    {
        if (Schema::hasTable('ship_templates')) {
            $template = ShipTemplate::query()->where('ship_class', $shipClass)->value('max_health');

            if ($template !== null) {
                return (int) $template;
            }
        }

        return match ($shipClass) {
            'Scout Corvette' => 80,
            'Strike Fighter' => 100,
            'Industrial Hauler' => 120,
            default => 100,
        };
    }
}
