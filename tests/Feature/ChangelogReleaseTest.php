<?php

use App\Models\ChangelogChangeItem;
use App\Models\ChangelogRelease;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('draft changelog release is not visible on show route', function () {
    $user = User::factory()->create();

    $release = ChangelogRelease::query()->create([
        'title' => 'Hidden build',
        'version_label' => '0.9.0',
        'slug' => '0-9-0',
        'release_date' => now()->toDateString(),
        'summary' => 'Not ready yet.',
        'status' => 'draft',
    ]);

    $this->actingAs($user)
        ->get(route('changelog.show', $release))
        ->assertNotFound();
});

test('published changelog release appears on index and show', function () {
    $user = User::factory()->create();

    $release = ChangelogRelease::query()->create([
        'title' => 'Stellar update',
        'version_label' => '1.0.0',
        'slug' => '1-0-0',
        'release_date' => now()->toDateString(),
        'summary' => 'First public notes.',
        'status' => 'published',
        'published_at' => now(),
    ]);

    ChangelogChangeItem::query()->create([
        'changelog_release_id' => $release->id,
        'category' => 'added',
        'body' => 'Alliance leaderboards are live.',
        'sort_order' => 1,
    ]);

    $this->actingAs($user)
        ->get(route('changelog'))
        ->assertOk()
        ->assertSee('Stellar update');

    $this->actingAs($user)
        ->get(route('changelog.show', $release))
        ->assertOk()
        ->assertSee('Alliance leaderboards are live.');
});
