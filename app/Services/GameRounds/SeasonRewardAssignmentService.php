<?php

namespace App\Services\GameRounds;

use App\Models\GameRoundArchive;
use App\Models\SeasonRewardGrant;
use App\Models\User;
use App\Services\Admin\AdminAudit;
use App\Services\Economy\ResourceLedgerService;
use App\Services\Messaging\InboxMessageService;
use App\Support\ResourceMap;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SeasonRewardAssignmentService
{
    public function __construct(
        private SeasonRewardEligibilityService $eligibility,
        private InboxMessageService $inbox,
        private ResourceLedgerService $ledger,
    ) {}

    /**
     * @return array{granted: int, skipped: int}
     */
    public function assign(GameRoundArchive $archive, User $admin, string $confirmPhrase): array
    {
        if ($confirmPhrase !== 'GRANT_REWARDS') {
            throw ValidationException::withMessages([
                'confirm_phrase' => __('Type GRANT_REWARDS to confirm.'),
            ]);
        }

        if ($archive->rewards_assigned_at !== null) {
            $stillPending = array_filter(
                $this->eligibility->previewWithStatus($archive->game_round_id, $archive->summary ?? []),
                fn (array $r) => $r['status'] === 'pending',
            );
            if ($stillPending === []) {
                throw ValidationException::withMessages([
                    'rewards' => __('Season rewards were already finalized for this round.'),
                ]);
            }
        }

        $summary = $archive->summary ?? [];
        $pending = array_filter(
            $this->eligibility->previewWithStatus($archive->game_round_id, $summary),
            fn (array $r) => $r['status'] === 'pending',
        );

        if ($pending === []) {
            throw ValidationException::withMessages([
                'rewards' => __('No pending rewards to assign.'),
            ]);
        }

        $granted = 0;
        $skipped = 0;

        DB::transaction(function () use ($archive, $admin, $pending, &$granted, &$skipped): void {
            $locked = GameRoundArchive::query()->lockForUpdate()->findOrFail($archive->id);

            foreach ($pending as $row) {
                $created = SeasonRewardGrant::query()->firstOrCreate(
                    [
                        'game_round_id' => $locked->game_round_id,
                        'user_id' => $row['user_id'],
                        'reward_key' => $row['reward_key'],
                    ],
                    [
                        'reward_type' => $row['reward_type'],
                        'reward_label' => $row['reward_label'],
                        'payload' => $row['payload'],
                        'granted_by_user_id' => $admin->id,
                        'granted_at' => now(),
                    ],
                );

                if (! $created->wasRecentlyCreated) {
                    $skipped++;

                    continue;
                }

                if ($row['reward_type'] === 'credits') {
                    $amount = (int) ($row['payload']['amount'] ?? 0);
                    if ($amount > 0) {
                        $user = User::query()->find($row['user_id']);
                        if ($user) {
                            $this->ledger->credit($user, null, [ResourceMap::ELECTRICITY => $amount]);
                        }
                    }
                }

                $user = User::query()->find($row['user_id']);
                if ($user) {
                    $detail = $row['reward_type'] === 'credits'
                        ? __('You received :amount Electricity for :label.', [
                            'amount' => number_format((int) ($row['payload']['amount'] ?? 0)),
                            'label' => $row['reward_label'],
                        ])
                        : __('You received the seasonal reward ":label".', ['label' => $row['reward_label']]);

                    $this->inbox->sendToUser(
                        $user,
                        'reward',
                        __('Season reward granted'),
                        $detail,
                        null,
                        ['game_round_id' => $locked->game_round_id],
                    );
                }

                $granted++;
            }

            $remaining = array_filter(
                $this->eligibility->previewWithStatus($locked->game_round_id, $locked->summary ?? []),
                fn (array $r) => $r['status'] === 'pending',
            );
            if ($remaining === []) {
                $locked->update(['rewards_assigned_at' => now()]);
            }
        });

        AdminAudit::log(
            $admin,
            'season.rewards',
            __('Assigned :g season rewards for round :id (:s skipped duplicates)', [
                'g' => $granted,
                'id' => $archive->game_round_id,
                's' => $skipped,
            ]),
            'game_rounds',
            ['archive_id' => $archive->id, 'granted' => $granted, 'skipped' => $skipped],
        );

        return ['granted' => $granted, 'skipped' => $skipped];
    }
}
