<?php

use App\Models\Child;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

test('the age group is derived from the date of birth', function (int $age, string $group) {
    $child = Child::factory()->create([
        'date_of_birth' => now()->subYears($age)->toDateString(),
    ]);

    expect($child->age_group)->toBe($group);
})->with([
    'age 5' => [5, '5-8'],
    'age 8' => [8, '5-8'],
    'age 9' => [9, '9-12'],
    'age 12' => [12, '9-12'],
    'age 13' => [13, '13-16'],
    'age 16' => [16, '13-16'],
]);

test('changing the date of birth updates the age group', function () {
    $child = Child::factory()->create([
        'date_of_birth' => now()->subYears(7)->toDateString(),
    ]);

    $child->update(['date_of_birth' => now()->subYears(14)->toDateString()]);

    expect($child->fresh()->age_group)->toBe('13-16');
});

test('a parent editing their own child does not trigger a notification', function () {
    Notification::fake();

    $parent = User::factory()->create();
    $child = Child::factory()->for($parent)->create();

    $this->actingAs($parent)->patch(route('portal.children.update', $child), [
        'first_name' => 'Renamed',
        'last_name' => $child->last_name,
        'date_of_birth' => $child->date_of_birth->toDateString(),
    ])->assertRedirect();

    Notification::assertNothingSent();
});

test('the children list does not issue extra queries per child', function () {
    $parent = User::factory()->create();
    Child::factory()->for($parent)->create();

    $queries = 0;
    DB::listen(function () use (&$queries): void {
        $queries++;
    });

    $this->actingAs($parent)->get(route('portal.children.index'))->assertOk();
    $withOneChild = $queries;

    Child::factory()->for($parent)->count(4)->create();

    $queries = 0;
    $this->actingAs($parent)->get(route('portal.children.index'))->assertOk();
    $withFiveChildren = $queries;

    expect($withFiveChildren)->toBe($withOneChild);
});
