<?php

namespace App\Services\Support;

use App\Models\GameRound;
use App\Models\SupportTicket;
use App\Models\SupportTicketUpdate;
use App\Models\User;
use App\Services\Admin\AdminAudit;
use App\Services\Messaging\InboxMessageService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class SupportTicketService
{
    public function __construct(
        private InboxMessageService $inbox,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createFromPlayer(User $user, array $data): SupportTicket
    {
        return DB::transaction(function () use ($user, $data): SupportTicket {
            $ticket = SupportTicket::query()->create([
                'user_id' => $user->id,
                'game_round_id' => $data['game_round_id'] ?? (Schema::hasTable('game_rounds') ? GameRound::active()?->id : null),
                'type' => $data['type'],
                'category' => $data['category'],
                'priority' => $data['priority'] ?? 'normal',
                'status' => 'new',
                'game_area' => $data['game_area'] ?: null,
                'subject' => $data['subject'],
                'message' => $data['message'],
                'last_player_message_at' => now(),
            ]);

            SupportTicketUpdate::query()->create([
                'support_ticket_id' => $ticket->id,
                'user_id' => $user->id,
                'is_internal' => false,
                'update_type' => 'player_message',
                'message' => $data['message'],
            ]);

            return $ticket;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function adminUpdate(SupportTicket $ticket, User $admin, array $data): SupportTicket
    {
        return DB::transaction(function () use ($ticket, $admin, $data): SupportTicket {
            $locked = SupportTicket::query()->lockForUpdate()->findOrFail($ticket->id);
            $oldStatus = $locked->status;

            $updates = [
                'status' => $data['status'],
                'priority' => $data['priority'],
                'category' => $data['category'],
                'game_area' => $data['game_area'] ?: null,
                'assigned_admin_user_id' => $data['assigned_admin_user_id'] ?: null,
                'last_admin_update_at' => now(),
            ];

            if (in_array($data['status'], ['resolved', 'closed'], true)) {
                $updates['resolved_at'] = now();
            } elseif ($locked->resolved_at !== null && ! in_array($data['status'], ['resolved', 'closed'], true)) {
                $updates['resolved_at'] = null;
            }

            $locked->update($updates);

            if (($data['internal_note'] ?? '') !== '' || $oldStatus !== $data['status']) {
                SupportTicketUpdate::query()->create([
                    'support_ticket_id' => $locked->id,
                    'user_id' => $admin->id,
                    'is_internal' => true,
                    'update_type' => $oldStatus !== $data['status'] ? 'status_change' : 'internal_note',
                    'old_status' => $oldStatus,
                    'new_status' => $data['status'],
                    'message' => $data['internal_note'] ?: null,
                ]);
            }

            AdminAudit::log(
                $admin,
                'support.ticket.update',
                __('Updated support ticket #:id', ['id' => $locked->id]),
                'support_tickets',
                [
                    'ticket_id' => $locked->id,
                    'old_status' => $oldStatus,
                    'new_status' => $data['status'],
                    'assigned_admin_user_id' => $data['assigned_admin_user_id'] ?: null,
                ],
            );

            if (
                $locked->user !== null
                && $oldStatus !== $data['status']
                && in_array($data['status'], ['waiting_for_player', 'resolved', 'closed'], true)
            ) {
                $this->inbox->sendSupportStatusUpdate($locked);
            }

            return $locked->fresh(['user', 'assignedAdmin', 'gameRound', 'updates.user']);
        });
    }
}
