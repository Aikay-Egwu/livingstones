<?php

use App\Models\Child;
use App\Models\GrowthArea;
use App\Models\GrowthRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('guests are redirected from the portal to login', function () {
    $this->get(route('portal.dashboard'))->assertRedirect(route('login'));
});

test('a parent sees only their own children on the dashboard', function () {
    $parent = User::factory()->create();
    Child::factory()->for($parent)->create(['first_name' => 'Ethan']);
    Child::factory()->create(['first_name' => 'Someone Else']);

    $this->actingAs($parent)
        ->get(route('portal.dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('portal/dashboard')
            ->has('children', 1)
            ->where('children.0.first_name', 'Ethan')
        );
});

test('a parent can register a child', function () {
    $parent = User::factory()->create();

    $this->actingAs($parent)
        ->post(route('portal.children.store'), [
            'first_name' => 'Amara',
            'last_name' => 'Okafor',
            'age_group' => '9-12',
            'whatsapp' => '447700900111',
        ])
        ->assertRedirect();

    expect($parent->children()->where('first_name', 'Amara')->exists())->toBeTrue();
});

test('a parent can update their own child', function () {
    $parent = User::factory()->create();
    $child = Child::factory()->for($parent)->create(['first_name' => 'Ethan']);

    $this->actingAs($parent)
        ->patch(route('portal.children.update', $child), [
            'first_name' => 'Ethaniel',
            'last_name' => $child->last_name,
            'age_group' => $child->age_group,
        ])
        ->assertRedirect();

    expect($child->fresh()->first_name)->toBe('Ethaniel');
});

test('a parent cannot update another parent\'s child', function () {
    $child = Child::factory()->create();

    $this->actingAs(User::factory()->create())
        ->patch(route('portal.children.update', $child), [
            'first_name' => 'Hacked',
            'last_name' => $child->last_name,
            'age_group' => $child->age_group,
        ])
        ->assertForbidden();

    expect($child->fresh()->first_name)->not->toBe('Hacked');
});

test('a parent can delete their own child', function () {
    $parent = User::factory()->create();
    $child = Child::factory()->for($parent)->create();

    $this->actingAs($parent)
        ->delete(route('portal.children.destroy', $child))
        ->assertRedirect();

    expect(Child::find($child->id))->toBeNull();
});

test('a parent sees their growth areas with recorded scores', function () {
    $parent = User::factory()->create();
    $area = GrowthArea::factory()->create(['name' => 'Scripture']);
    GrowthRecord::factory()->for($area, 'area')->for($parent, 'member')->create(['score' => 4]);

    $this->actingAs($parent)
        ->get(route('portal.growth.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('portal/growth')
            ->where('areas.0.name', 'Scripture')
            ->where('areas.0.latest_score', 4)
            ->where('maxScore', 5)
        );
});
