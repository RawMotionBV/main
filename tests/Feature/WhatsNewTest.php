<?php

use App\Models\ChangelogRelease;
use App\Models\User;
use App\Models\WhatsNewAcknowledgement;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('player sees whats new modal once and dismiss hides it on next dashboard load', function () {
    $user = User::factory()->create();

    $release = ChangelogRelease::query()->create([
        'title' => 'Fleet overhaul',
        'version_label' => '1.2.0',
        'slug' => '1-2-0',
        'release_date' => now()->toDateString(),
        'summary' => 'Ship systems rebalance.',
        'status' => 'published',
        'published_at' => now(),
        'show_in_whats_new' => true,
        'whats_new_summary' => 'Commanders get faster repairs.',
        'whats_new_highlights' => [
            ['type' => 'added', 'title' => 'Repair queue', 'body' => 'Queue multiple hull jobs.'],
        ],
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Fleet overhaul')
        ->assertSee('Commanders get faster repairs.')
        ->assertSee('Repair queue');

    expect(WhatsNewAcknowledgement::query()->where('user_id', $user->id)->count())->toBe(0);

    $this->actingAs($user)
        ->post(route('whats-new.dismiss'), [
            'changelog_release_id' => $release->id,
        ])
        ->assertRedirect();

    expect(WhatsNewAcknowledgement::query()->where('user_id', $user->id)->count())->toBe(1);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee('Fleet overhaul');
});

test('unhighlighted or draft releases do not trigger modal', function () {
    $user = User::factory()->create();

    ChangelogRelease::query()->create([
        'title' => 'Hidden draft',
        'version_label' => '0.9',
        'slug' => '0-9',
        'release_date' => now()->toDateString(),
        'status' => 'draft',
        'show_in_whats_new' => true,
    ]);

    ChangelogRelease::query()->create([
        'title' => 'Published quiet',
        'version_label' => '1.0',
        'slug' => '1-0',
        'release_date' => now()->toDateString(),
        'status' => 'published',
        'published_at' => now(),
        'show_in_whats_new' => false,
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee('Hidden draft')
        ->assertDontSee('Published quiet');
});
