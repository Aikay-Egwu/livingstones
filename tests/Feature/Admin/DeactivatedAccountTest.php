<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('a deactivated account is logged out on its next request', function () {
    $user = User::factory()->create(['deactivated_at' => now()]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertRedirect(route('login'));

    expect(auth()->check())->toBeFalse();
});

test('an active account can reach the dashboard', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('dashboard'))->assertOk();
});

test('a guest is unaffected by the deactivation guard', function () {
    $this->get(route('home'))->assertOk();
});
