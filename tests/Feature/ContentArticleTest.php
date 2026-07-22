<?php

use App\Models\AdminAuditLog;
use App\Models\ContentArticle;
use App\Models\Role;
use App\Models\User;
use App\Support\AdminRole;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

test('draft article is hidden on public news show', function () {
    $author = User::factory()->create();

    $article = ContentArticle::query()->create([
        'title' => 'Secret draft',
        'slug' => 'secret-draft',
        'body' => 'Not ready yet.',
        'content_type' => 'news',
        'status' => 'draft',
        'author_user_id' => $author->id,
    ]);

    $this->get(route('news.show', $article->slug))->assertNotFound();
});

test('published article is visible on public news show', function () {
    $author = User::factory()->create();

    $article = ContentArticle::query()->create([
        'title' => 'Launch announcement',
        'slug' => 'launch-announcement',
        'body' => 'We are live!',
        'content_type' => 'news',
        'status' => 'published',
        'published_at' => now()->subHour(),
        'author_user_id' => $author->id,
    ]);

    $this->get(route('news.show', $article->slug))
        ->assertOk()
        ->assertSee('Launch announcement')
        ->assertSee('We are live!');
});

test('published article appears on news index', function () {
    $author = User::factory()->create();

    ContentArticle::query()->create([
        'title' => 'Weekly update',
        'slug' => 'weekly-update',
        'body' => 'Balance tweaks inside.',
        'content_type' => 'update',
        'status' => 'published',
        'published_at' => now(),
        'author_user_id' => $author->id,
    ]);

    $this->get(route('news.index'))
        ->assertOk()
        ->assertSee('Weekly update');
});

test('publishing from admin writes audit log', function () {
    $admin = User::factory()->create();
    $admin->roles()->attach(Role::query()->where('name', AdminRole::CONTENT_MANAGER)->firstOrFail());

    $this->actingAs($admin)
        ->post(route('admin.content-articles.store'), [
            'title' => 'Ops report',
            'body' => '## Hello commanders',
            'content_type' => 'devlog',
            'status' => 'published',
        ])
        ->assertRedirect();

    expect(AdminAuditLog::query()->where('action', 'content.publish')->exists())->toBeTrue();
});
