<?php

use App\Models\MessageCampaign;
use App\Models\PlayerMessage;
use App\Models\Role;
use App\Models\User;
use App\Support\AdminPermission;
use App\Support\AdminRole;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

test('player can view inbox and opening message marks it as read', function () {
    $user = User::factory()->create();
    $message = PlayerMessage::query()->create([
        'user_id' => $user->id,
        'category' => 'announcement',
        'title' => 'Welcome',
        'body' => 'Command wants your attention.',
    ]);

    $this->actingAs($user)
        ->get(route('inbox.index'))
        ->assertOk()
        ->assertSee('Welcome');

    $this->actingAs($user)
        ->get(route('inbox.show', $message))
        ->assertOk();

    expect($message->fresh()->read_at)->not->toBeNull();
});

test('admin with messaging send permission can send campaign to specific user', function () {
    $admin = User::factory()->create();
    $admin->roles()->attach(Role::query()->where('name', AdminRole::GAME_ADMIN)->firstOrFail());

    $player = User::factory()->create(['email' => 'pilot@example.test']);

    $this->actingAs($admin)
        ->post(route('admin.messaging.store'), [
            'category' => 'maintenance',
            'title' => 'Maintenance notice',
            'body' => 'Servers will restart tonight.',
            'audience_type' => 'specific_users',
            'specific_users' => $player->email,
            'is_urgent' => 1,
        ])
        ->assertRedirect(route('admin.messaging.index'));

    $campaign = MessageCampaign::query()->first();
    expect($campaign)->not->toBeNull()
        ->and($campaign->recipient_count)->toBe(1);

    expect(PlayerMessage::query()->where('user_id', $player->id)->count())->toBe(1);
});

test('support viewer can view messaging history but not send', function () {
    $admin = User::factory()->create();
    $admin->roles()->attach(Role::query()->where('name', AdminRole::SUPPORT_VIEWER)->firstOrFail());

    $this->actingAs($admin)->get(route('admin.messaging.index'))->assertOk();
    $this->actingAs($admin)->get(route('admin.messaging.create'))->assertForbidden();
});

test('messaging permissions are registered', function () {
    expect(AdminPermission::all())
        ->toContain(AdminPermission::MESSAGING_VIEW)
        ->toContain(AdminPermission::MESSAGING_SEND);
});
