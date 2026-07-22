<?php

namespace App\Services\Support;

use App\Models\GameRound;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

final class AdminSupportDashboardService
{
    /**
     * @return array<string, mixed>
     */
    public function build(Request $request): array
    {
        $filters = [
            'type' => $request->string('type')->toString(),
            'status' => $request->string('status')->toString(),
            'category' => $request->string('category')->toString(),
            'priority' => $request->string('priority')->toString(),
            'from' => $request->string('from')->toString(),
            'to' => $request->string('to')->toString(),
        ];

        $query = SupportTicket::query()
            ->with(['user:id,name,email', 'assignedAdmin:id,name', 'gameRound:id,name'])
            ->orderByRaw("CASE WHEN status IN ('new','open','in_review') THEN 0 ELSE 1 END")
            ->orderByDesc('created_at');

        $this->applyFilters($query, $filters);

        return [
            'filters' => $filters,
            'tickets' => $query->paginate(20)->withQueryString(),
            'summary' => $this->summary($filters),
            'charts' => [
                'volume_by_day' => $this->volumeByDay($filters),
                'top_categories' => $this->topCategories($filters),
            ],
            'types' => SupportTicketCatalog::types(),
            'statuses' => SupportTicketCatalog::statuses(),
            'categories' => SupportTicketCatalog::categories(),
            'priorities' => SupportTicketCatalog::priorities(),
        ];
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Builder<SupportTicket>  $query
     * @param  array<string, string>  $filters
     */
    private function applyFilters($query, array $filters): void
    {
        foreach (['type', 'status', 'category', 'priority'] as $field) {
            if ($filters[$field] !== '') {
                $query->where($field, $filters[$field]);
            }
        }

        if ($filters['from'] !== '') {
            $query->whereDate('created_at', '>=', $filters['from']);
        }
        if ($filters['to'] !== '') {
            $query->whereDate('created_at', '<=', $filters['to']);
        }
    }

    /**
     * @param  array<string, string>  $filters
     * @return array<string, mixed>
     */
    private function summary(array $filters): array
    {
        $query = SupportTicket::query();
        $this->applyFilters($query, $filters);

        $activeRound = Schema::hasTable('game_rounds') ? GameRound::active() : null;
        $roundVolume = 0;
        if ($activeRound?->start_at) {
            $roundVolume = SupportTicket::query()
                ->whereDate('created_at', '>=', $activeRound->start_at->format('Y-m-d'))
                ->count();
        }

        return [
            'total' => (clone $query)->count(),
            'unresolved' => (clone $query)->whereNotIn('status', ['resolved', 'closed'])->count(),
            'urgent' => (clone $query)->where('priority', 'urgent')->count(),
            'current_round_volume' => $roundVolume,
        ];
    }

    /**
     * @param  array<string, string>  $filters
     * @return list<array{label: string, value: int, percent: float}>
     */
    private function volumeByDay(array $filters): array
    {
        $query = SupportTicket::query()
            ->selectRaw('DATE(created_at) as day, COUNT(*) as total')
            ->groupBy('day')
            ->orderByDesc('day')
            ->limit(14);

        $this->applyFilters($query, $filters);

        $rows = $query->get()->reverse()->values();
        $values = $rows->pluck('total')->map(fn ($v) => (int) $v)->all();
        $max = max([1, ...$values]);

        return $rows->map(fn ($row) => [
            'label' => (string) $row->day,
            'value' => (int) $row->total,
            'percent' => round(((int) $row->total / $max) * 100, 1),
        ])->all();
    }

    /**
     * @param  array<string, string>  $filters
     * @return list<array{label: string, value: int, percent: float}>
     */
    private function topCategories(array $filters): array
    {
        $query = SupportTicket::query()
            ->select('category')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('category')
            ->orderByDesc('total')
            ->limit(8);

        $this->applyFilters($query, $filters);

        $rows = $query->get();
        $values = $rows->pluck('total')->map(fn ($v) => (int) $v)->all();
        $max = max([1, ...$values]);

        return $rows->map(fn ($row) => [
            'label' => (string) $row->category,
            'value' => (int) $row->total,
            'percent' => round(((int) $row->total / $max) * 100, 1),
        ])->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function detailData(SupportTicket $ticket): array
    {
        return [
            'ticket' => $ticket->load(['user:id,name,email', 'assignedAdmin:id,name', 'gameRound:id,name', 'updates.user:id,name,email']),
            'admins' => User::query()->whereHas('roles')->orderBy('name')->get(['id', 'name']),
            'statuses' => SupportTicketCatalog::statuses(),
            'categories' => SupportTicketCatalog::categories(),
            'priorities' => SupportTicketCatalog::priorities(),
            'gameAreas' => SupportTicketCatalog::gameAreas(),
        ];
    }
}
