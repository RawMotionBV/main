<?php

test('marketing home page is publicly accessible', function () {
    $this->get(route('marketing.home'))
        ->assertOk()
        ->assertSee(config('app.name'), false);
});

test('how it works page is publicly accessible', function () {
    $this->get(route('marketing.how-it-works'))
        ->assertOk()
        ->assertSee('How it works', false);
});

test('authenticated users can still view marketing home', function () {
    $user = \App\Models\User::factory()->create();

    $this->actingAs($user)
        ->get(route('marketing.home'))
        ->assertOk();
});
