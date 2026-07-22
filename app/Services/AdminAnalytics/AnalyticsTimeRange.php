<?php

namespace App\Services\AdminAnalytics;

use App\Models\GameRound;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Resolves analytics query windows (current period + optional comparison period).
 */
final class AnalyticsTimeRange
{
    public const PRESET_TODAY = 'today';

    public const PRESET_7D = '7d';

    public const PRESET_28D = '28d';

    public const PRESET_ROUND = 'round';

    public const PRESET_LIFETIME = 'lifetime';

    public const PRESET_CUSTOM = 'custom';

    public function __construct(
        public readonly string $preset,
        public readonly Carbon $start,
        public readonly Carbon $end,
        public readonly ?Carbon $compareStart = null,
        public readonly ?Carbon $compareEnd = null,
        public readonly ?GameRound $round = null,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $preset = $request->string('range')->toString();
        if ($preset === '') {
            $preset = self::PRESET_ROUND;
        }

        $now = now();

        return match ($preset) {
            self::PRESET_TODAY => self::fixedDays($preset, $now->copy()->startOfDay(), $now->copy()->endOfDay(), 1),
            self::PRESET_7D => self::fixedDays($preset, $now->copy()->subDays(6)->startOfDay(), $now->copy()->endOfDay(), 7),
            self::PRESET_28D => self::fixedDays($preset, $now->copy()->subDays(27)->startOfDay(), $now->copy()->endOfDay(), 28),
            self::PRESET_LIFETIME => new self(
                $preset,
                Carbon::parse('2020-01-01')->startOfDay(),
                $now->copy()->endOfDay(),
                null,
                null,
                null,
            ),
            self::PRESET_CUSTOM => self::custom($request, $now),
            default => self::currentRound($now),
        };
    }

    private static function fixedDays(string $preset, Carbon $start, Carbon $end, int $lengthDays): self
    {
        $compareEnd = $start->copy()->subSecond();
        $compareStart = $compareEnd->copy()->subDays($lengthDays - 1)->startOfDay();

        return new self($preset, $start, $end, $compareStart, $compareEnd, null);
    }

    private static function custom(Request $request, Carbon $now): self
    {
        $from = $request->date('from') ?? $now->copy()->subDays(6)->startOfDay();
        $to = $request->date('to') ?? $now->copy()->endOfDay();
        if ($from->greaterThan($to)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }

        $days = max(1, $from->diffInDays($to) + 1);
        $compareEnd = $from->copy()->subSecond();
        $compareStart = $compareEnd->copy()->subDays($days - 1)->startOfDay();

        return new self(self::PRESET_CUSTOM, $from->copy()->startOfDay(), $to->copy()->endOfDay(), $compareStart, $compareEnd, null);
    }

    private static function currentRound(Carbon $now): self
    {
        $round = GameRound::active() ?? GameRound::query()->orderByDesc('start_at')->first();

        if ($round?->start_at) {
            $start = $round->start_at->copy()->startOfDay();
            $end = ($round->end_at ?? $now)->copy()->endOfDay();
            if ($end->isFuture()) {
                $end = $now->copy()->endOfDay();
            }

            $previous = GameRound::query()
                ->where('start_at', '<', $round->start_at)
                ->orderByDesc('start_at')
                ->first();

            $compareStart = $previous?->start_at?->copy()->startOfDay();
            $compareEnd = $previous?->end_at?->copy()->endOfDay();

            return new self(self::PRESET_ROUND, $start, $end, $compareStart, $compareEnd, $round);
        }

        return self::fixedDays(self::PRESET_7D, $now->copy()->subDays(6)->startOfDay(), $now->copy()->endOfDay(), 7);
    }

    /**
     * @return array<string, mixed>
     */
    public function toMeta(): array
    {
        return [
            'preset' => $this->preset,
            'start' => $this->start->toIso8601String(),
            'end' => $this->end->toIso8601String(),
            'label' => $this->label(),
            'compare_start' => $this->compareStart?->toIso8601String(),
            'compare_end' => $this->compareEnd?->toIso8601String(),
            'has_comparison' => $this->compareStart !== null && $this->compareEnd !== null,
        ];
    }

    public function label(): string
    {
        return match ($this->preset) {
            self::PRESET_TODAY => __('Today'),
            self::PRESET_7D => __('Last 7 days'),
            self::PRESET_28D => __('Last 28 days'),
            self::PRESET_ROUND => $this->round
                ? __('Current round: :name', ['name' => $this->round->name])
                : __('Current round'),
            self::PRESET_LIFETIME => __('Lifetime'),
            self::PRESET_CUSTOM => __(':from → :to', [
                'from' => $this->start->format('Y-m-d'),
                'to' => $this->end->format('Y-m-d'),
            ]),
            default => __('Selected period'),
        };
    }
}
