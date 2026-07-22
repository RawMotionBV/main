<?php

namespace App\Services\Messaging;

use App\Models\MessageCampaign;
use App\Models\PlayerMessage;
use App\Models\SupportTicket;
use App\Models\User;

final class InboxMessageService
{
    /**
     * @param  array<string, mixed>  $meta
     */
    public function sendToUser(
        User $user,
        string $category,
        string $title,
        string $body,
        ?MessageCampaign $campaign = null,
        array $meta = []
    ): PlayerMessage {
        return PlayerMessage::query()->create([
            'user_id' => $user->id,
            'message_campaign_id' => $campaign?->id,
            'related_support_ticket_id' => $meta['support_ticket_id'] ?? null,
            'related_game_round_id' => $meta['game_round_id'] ?? null,
            'category' => $category,
            'title' => $title,
            'body' => $body,
            'is_urgent' => (bool) ($meta['is_urgent'] ?? false),
            'expires_at' => $meta['expires_at'] ?? null,
        ]);
    }

    public function sendSupportStatusUpdate(SupportTicket $ticket): void
    {
        if ($ticket->user === null) {
            return;
        }

        $this->sendToUser(
            $ticket->user,
            'support',
            __('Support ticket #:id updated', ['id' => $ticket->id]),
            __('Your support request ":subject" is now marked as :status.', [
                'subject' => $ticket->subject,
                'status' => str_replace('_', ' ', $ticket->status),
            ]),
            null,
            ['support_ticket_id' => $ticket->id]
        );
    }

    public function markRead(PlayerMessage $message): void
    {
        if ($message->read_at === null) {
            $message->update(['read_at' => now()]);
        }
    }
}
