<?php

namespace App\Services\War;

use App\Enums\BattleWinnerSide;
use App\Models\BattleLog;
use App\Models\PlayerRoundScoreEvent;
use App\Services\Defense\DefenseBattleReportFormatter;
use Illuminate\Support\Collection;

final class BattleReportBuilder
{
    public function __construct(
        private DefenseBattleReportFormatter $defenseReportFormatter,
    ) {}

    /**
     * @return list<string>
     */
    public function summaryLines(BattleLog $log): array
    {
        $log->loadMissing(['participants.user', 'factors', 'battle', 'gameRound']);

        $lines = [];
        $roundName = $log->gameRound?->name ?? __('Unknown round');
        $lines[] = __('Battle report · :round', ['round' => $roundName]);
        $lines[] = __('Resolved :time UTC', ['time' => $log->resolved_at->format('Y-m-d H:i')]);

        $winnerLabel = match ($log->summary_key) {
            'draw' => __('Stalemate — neither side secured the objective'),
            'retreat' => __('Attacking force withdrew'),
            default => $log->winner_side === BattleWinnerSide::Attackers
                ? __('Attackers victorious')
                : __('Defenders held the line'),
        };

        $lines[] = $winnerLabel;

        $attackFactor = $log->factors->firstWhere('factor_key', 'attack_power_total');
        $defenseFactor = $log->factors->firstWhere('factor_key', 'defense_power_total');
        if ($attackFactor && $defenseFactor) {
            $lines[] = __('Power totals — attack :atk vs defense :def', [
                'atk' => $attackFactor->meta['value'] ?? 0,
                'def' => $defenseFactor->meta['value'] ?? 0,
            ]);
        }

        $snapshots = $log->battle_snapshots ?? [];
        if (isset($snapshots['attacker_roll'], $snapshots['defender_roll'])) {
            $lines[] = __('Combat rolls — attack :ar vs defense :dr', [
                'ar' => $snapshots['attacker_roll'],
                'dr' => $snapshots['defender_roll'],
            ]);
        }

        if (isset($snapshots['fleet_strike']) && is_array($snapshots['fleet_strike'])) {
            $strike = $snapshots['fleet_strike'];
            $lines[] = __('Fleet strike — :outcome', ['outcome' => str_replace('_', ' ', (string) ($strike['outcome'] ?? ''))]);
            $lines[] = __('Hull losses — attack :a · defense :d', [
                'a' => $strike['attacker_ships_lost'] ?? 0,
                'd' => $strike['defender_ships_lost'] ?? 0,
            ]);
            if (($strike['loot'] ?? []) !== []) {
                $lines[] = __('Loot secured: :loot', [
                    'loot' => collect($strike['loot'])->map(fn ($v, $k) => "$k +$v")->implode(', '),
                ]);
            }
            if (is_array($strike['planet_damage'] ?? null)) {
                $lines[] = __('Target defense integrity: :pct%', [
                    'pct' => $strike['planet_damage']['defense_integrity'] ?? '?',
                ]);
            }
            if (($strike['reinforcements'] ?? []) !== []) {
                $lines[] = __('Allied reinforcements in battle: :n', ['n' => count($strike['reinforcements'])]);
            }
            if (($strike['interceptions'] ?? []) !== []) {
                $lines[] = __('Interceptions before battle: :n', ['n' => count($strike['interceptions'])]);
            }
            if (is_array($strike['defense_layers'] ?? null)) {
                foreach ($this->defenseReportFormatter->summaryLines($strike['defense_layers']) as $defenseLine) {
                    $lines[] = $defenseLine;
                }
            }
        }

        $lines[] = __('Participants:');
        foreach ($log->participants as $participant) {
            $lines[] = sprintf(
                '• %s (%s) — %d ships, %d power, %+d pts',
                $participant->user->name,
                str_replace('_', ' ', $participant->role->value),
                $participant->ships_committed,
                $participant->power_contribution,
                $participant->point_delta,
            );
        }

        return $lines;
    }

    public function summaryBody(BattleLog $log): string
    {
        return implode("\n", $this->summaryLines($log));
    }

    /**
     * @return Collection<int, PlayerRoundScoreEvent>
     */
    public function scoreEventsForBattle(BattleLog $log): Collection
    {
        return PlayerRoundScoreEvent::query()
            ->where('reason', 'like', 'battle_%')
            ->where('meta->battle_id', $log->battle_id)
            ->with('playerRoundScore.user')
            ->orderBy('id')
            ->get();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function defenseDetail(BattleLog $log): ?array
    {
        $strike = $log->battle_snapshots['fleet_strike'] ?? null;
        if (! is_array($strike) || ! is_array($strike['defense_layers'] ?? null)) {
            return null;
        }

        return $this->defenseReportFormatter->detailPanel($strike['defense_layers']);
    }
}
