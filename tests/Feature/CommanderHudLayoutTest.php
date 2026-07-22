<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommanderHudLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_player_pages_include_systems_and_resource_hud(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('gc-systems-bar', false);
        $response->assertSee('gc-resource-hud-bar', false);
        $response->assertSee(__('Training'), false);
        $response->assertSee(__('Inbox'), false);
    }
}
