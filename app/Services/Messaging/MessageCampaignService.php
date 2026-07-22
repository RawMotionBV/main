<?php

namespace App\Services\Messaging;

use App\Models\EventLog;
use App\Models\GameRound;
use App\Models\MessageCampaign;
use App\Models\User;
use App\Services\Admin\AdminAudit;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class MessageCampaignService
{
    public function __construct(
        private InboxMessageService $inbox,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function send(User $admin, array $data): MessageCampaign
    {
        return DB::transaction(function () use ($admin, $data): MessageCampaign {
            $recipients = $this->resolveRecipients($data);

            $campaign = MessageCampaign::query()->create([
                'created_by_user_id' => $admin->id,
                'category' => $data['category'],
                'title' => $data['title'],
                'body' => $data['body'],
                'audience_type' => $data['audience_type'],
                'audience_meta' => $data['audience_meta'] ?? null,
                'recipient_count' => $recipients->count(),
                'sent_at' => now(),
            ]);

            foreach ($recipients as $user) {
                $this->inbox->sendToUser(
                    $user,
                    $data['category'],
                    $data['title'],
                    $data['body'],
                    $campaign,
                    [
                        'game_round_id' => $data['game_round_id'] ?? null,
                        'is_urgent' => (bool) ($data['is_urgent'] ?? false),
                    ],
                );
            }

            AdminAudit::log(
                $admin,
                'messaging.send',
                __('Sent inbox campaign ":title" to :count players', [
                    'title' => $campaign->title,
                    'count' => $campaign->recipient_count,
                ]),
                'messaging',
                [
                    'campaign_id' => $campaign->id,
                    'audience_type' => $campaign->audience_type,
                    'recipient_count' => $campaign->recipient_count,
                ],
            );

            return $campaign;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return Collection<int, User>
     */
    private function resolveRecipients(array $data): Collection
    {
        return match ($data['audience_type']) {
            'all_players' => User::query()->whereHas('playerProfile')->orderBy('id')->get(),
            'active_players' => $this->activePlayers(),
            'current_round_participants' => $this->currentRoundParticipants(),
            'specific_users' => $this->specificUsers((string) ($data['specific_users'] ?? '')),
            default => collect(),
        };
    }

    /**
     * @return Collection<int, User>
     */
    private function activePlayers(): Collection
    {
        $ids = EventLog::query()
            ->whereNotIn('category', ['system', 'admin'])
            ->whereBetween('happened_at', [now()->subDays(28)->startOfDay(), now()->endOfDay()])
            ->distinct()
            ->pluck('user_id');

        return User::query()->whereIn('id', $ids)->orderBy('id')->get();
    }

    /**
     * @return Collection<int, User>
     */
    private function currentRoundParticipants(): Collection
    {
        if (! Schema::hasTable('game_rounds')) {
            return collect();
        }

        $round = GameRound::active();
        if ($round?->start_at === null) {
            return collect();
        }

        $ids = EventLog::query()
            ->whereNotIn('category', ['system', 'admin'])
            ->whereBetween('happened_at', [$round->start_at->copy()->startOfDay(), now()->endOfDay()])
            ->distinct()
            ->pluck('user_id');

        return User::query()->whereIn('id', $ids)->orderBy('id')->get();
    }

    /**
     * @return Collection<int, User>
     */
    private function specificUsers(string $raw): Collection
    {
        $tokens = collect(preg_split('/[\s,;]+/', $raw) ?: [])
            ->map(fn ($value) => trim((string) $value))
            ->filter()
            ->values();

        if ($tokens->isEmpty()) {
            return collect();
        }

        $ids = $tokens->filter(fn ($token) => ctype_digit($token))->map(fn ($token) => (int) $token);
        $emails = $tokens->filter(fn ($token) => str_contains($token, '@'));

        return User::query()
            ->where(function ($q) use ($ids, $emails): void {
                if ($ids->isNotEmpty()) {
                    $q->orWhereIn('id', $ids);
                }
                if ($emails->isNotEmpty()) {
                    $q->orWhereIn('email', $emails);
                }
            })
            ->orderBy('id')
            ->get();
    }
}
