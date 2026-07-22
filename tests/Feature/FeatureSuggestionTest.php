<?php

use App\Models\AdminAuditLog;
use App\Models\FeatureSuggestion;
use App\Models\FeatureSuggestionVote;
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

test('player can submit a feature suggestion', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('suggestions.store'), [
            'title' => 'Better mine yields display',
            'summary' => 'Show projected yield before committing',
            'description' => 'When selecting a mining action, show the expected ore output and duration so players can compare options.',
            'category' => 'mines',
            'disclaimer_ack' => '1',
        ])
        ->assertRedirect();

    $suggestion = FeatureSuggestion::query()->first();
    expect($suggestion)->not->toBeNull()
        ->and($suggestion->title)->toBe('Better mine yields display')
        ->and($suggestion->slug)->toBe('better-mine-yields-display')
        ->and($suggestion->status)->toBe('new')
        ->and($suggestion->user_id)->toBe($user->id);
});

test('player can vote once and unvote', function () {
    $user = User::factory()->create();
    $suggestion = FeatureSuggestion::query()->create([
        'user_id' => $user->id,
        'title' => 'QoL idea',
        'slug' => 'qol-idea',
        'description' => 'A quality of life improvement that helps many commanders during long sessions.',
        'category' => 'quality_of_life',
        'status' => 'new',
        'vote_count' => 0,
        'visibility' => 'public',
    ]);

    $this->actingAs($user)
        ->post(route('suggestions.vote', $suggestion))
        ->assertSessionHas('status');

    $suggestion->refresh();
    expect($suggestion->vote_count)->toBe(1)
        ->and(FeatureSuggestionVote::query()->count())->toBe(1);

    $this->actingAs($user)
        ->post(route('suggestions.vote', $suggestion))
        ->assertSessionHas('status');

    $suggestion->refresh();
    expect($suggestion->vote_count)->toBe(1);

    $this->actingAs($user)
        ->delete(route('suggestions.unvote', $suggestion))
        ->assertSessionHas('status');

    $suggestion->refresh();
    expect($suggestion->vote_count)->toBe(0)
        ->and(FeatureSuggestionVote::query()->count())->toBe(0);
});

test('player cannot vote on declined suggestions', function () {
    $user = User::factory()->create();
    $suggestion = FeatureSuggestion::query()->create([
        'user_id' => $user->id,
        'title' => 'Declined idea',
        'slug' => 'declined-idea',
        'description' => 'This was reviewed and declined because it is out of scope for the current season.',
        'category' => 'new_content',
        'status' => 'declined',
        'vote_count' => 0,
        'visibility' => 'public',
    ]);

    $this->actingAs($user)
        ->from(route('suggestions.show', $suggestion))
        ->post(route('suggestions.vote', $suggestion))
        ->assertSessionHasErrors('vote');

    expect($suggestion->fresh()->vote_count)->toBe(0);
});

test('game admin can update suggestion status and merge duplicate', function () {
    $admin = User::factory()->create();
    $admin->roles()->attach(Role::query()->where('name', AdminRole::GAME_ADMIN)->firstOrFail());

    $player = User::factory()->create();
    $canonical = FeatureSuggestion::query()->create([
        'user_id' => $player->id,
        'title' => 'Canonical idea',
        'slug' => 'canonical-idea',
        'description' => 'The main tracked suggestion for this feature area with enough detail to evaluate.',
        'category' => 'ui_ux',
        'status' => 'under_review',
        'vote_count' => 3,
        'visibility' => 'public',
    ]);

    $duplicate = FeatureSuggestion::query()->create([
        'user_id' => $player->id,
        'title' => 'Duplicate idea',
        'slug' => 'duplicate-idea',
        'description' => 'Same request phrased differently so staff should merge it into the canonical thread.',
        'category' => 'ui_ux',
        'status' => 'new',
        'vote_count' => 1,
        'visibility' => 'public',
    ]);

    $this->actingAs($admin)
        ->put(route('admin.suggestions.update', $duplicate), [
            'status' => 'new',
            'category' => 'ui_ux',
            'visibility' => 'public',
            'admin_notes' => 'Merged into canonical thread.',
            'admin_priority' => null,
            'duplicate_of_id' => $canonical->id,
        ])
        ->assertSessionHas('status');

    $duplicate->refresh();
    expect($duplicate->status)->toBe('duplicate')
        ->and($duplicate->duplicate_of_id)->toBe($canonical->id);

    expect(AdminAuditLog::query()->where('action', 'suggestions.update')->exists())->toBeTrue();

    $this->actingAs($player)
        ->get(route('suggestions.show', $duplicate))
        ->assertRedirect(route('suggestions.show', $canonical));
});

test('suggestions permissions are registered', function () {
    expect(AdminPermission::all())
        ->toContain(AdminPermission::SUGGESTIONS_VIEW)
        ->toContain(AdminPermission::SUGGESTIONS_MANAGE);
});
