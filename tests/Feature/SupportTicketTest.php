<?php

use App\Models\Role;
use App\Models\SupportTicket;
use App\Models\SupportTicketUpdate;
use App\Models\User;
use App\Support\AdminPermission;
use App\Support\AdminRole;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

test('player can submit a support ticket', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('support.store'), [
            'type' => 'bug',
            'category' => 'missions',
            'priority' => 'high',
            'game_area' => 'missions',
            'subject' => 'Mission got stuck',
            'message' => 'My mission never resolved after the timer expired.',
        ])
        ->assertRedirect(route('support.index'));

    $ticket = SupportTicket::query()->first();
    expect($ticket)->not->toBeNull()
        ->and($ticket->type)->toBe('bug')
        ->and($ticket->status)->toBe('new');

    expect(SupportTicketUpdate::query()->where('support_ticket_id', $ticket->id)->count())->toBe(1);
});

test('support viewer can browse admin support queue', function () {
    $admin = User::factory()->create();
    $admin->roles()->attach(Role::query()->where('name', AdminRole::SUPPORT_VIEWER)->firstOrFail());

    $this->actingAs($admin)->get(route('admin.support.index'))->assertOk();
});

test('content manager cannot browse admin support queue', function () {
    $admin = User::factory()->create();
    $admin->roles()->attach(Role::query()->where('name', AdminRole::CONTENT_MANAGER)->firstOrFail());

    $this->actingAs($admin)->get(route('admin.support.index'))->assertForbidden();
});

test('game admin can update support ticket status and create internal note', function () {
    $admin = User::factory()->create();
    $admin->roles()->attach(Role::query()->where('name', AdminRole::GAME_ADMIN)->firstOrFail());

    $player = User::factory()->create();
    $ticket = SupportTicket::query()->create([
        'user_id' => $player->id,
        'type' => 'support',
        'category' => 'account_support',
        'priority' => 'normal',
        'status' => 'new',
        'subject' => 'Need help',
        'message' => 'Please help with my account.',
        'last_player_message_at' => now(),
    ]);

    $this->actingAs($admin)
        ->put(route('admin.support.update', $ticket), [
            'status' => 'in_review',
            'priority' => 'high',
            'category' => 'account_support',
            'game_area' => 'account',
            'assigned_admin_user_id' => $admin->id,
            'internal_note' => 'Reproducing account state now.',
        ])
        ->assertSessionHas('status');

    $ticket->refresh();
    expect($ticket->status)->toBe('in_review')
        ->and($ticket->priority)->toBe('high')
        ->and($ticket->assigned_admin_user_id)->toBe($admin->id);

    expect(SupportTicketUpdate::query()->where('support_ticket_id', $ticket->id)->count())->toBe(1);
});

test('support permissions are registered', function () {
    expect(AdminPermission::all())
        ->toContain(AdminPermission::SUPPORT_VIEW)
        ->toContain(AdminPermission::SUPPORT_MANAGE);
});
