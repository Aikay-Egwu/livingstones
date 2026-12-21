<?php

use App\Actions\ResolveEligibleClasses;
use App\Models\ClassRoom;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('a child is eligible from the day they reach the minimum age', function () {
    $service = app(ResolveEligibleClasses::class);
    $class = ClassRoom::factory()->create(['min_age' => 5, 'max_age' => 8]);

    // On their 5th birthday they qualify; the day before they do not.
    expect($service->isEligible(now()->subYears(5), $class->id))->toBeTrue()
        ->and($service->isEligible(now()->subYears(5)->addDay(), $class->id))->toBeFalse();
});

test('a child stops being eligible once they exceed the maximum age', function () {
    $service = app(ResolveEligibleClasses::class);
    $class = ClassRoom::factory()->create(['min_age' => 5, 'max_age' => 8]);

    expect($service->isEligible(now()->subYears(8), $class->id))->toBeTrue()
        ->and($service->isEligible(now()->subYears(9), $class->id))->toBeFalse();
});

test('inactive classes are never eligible', function () {
    $service = app(ResolveEligibleClasses::class);
    $class = ClassRoom::factory()->inactive()->create(['min_age' => 5, 'max_age' => 8]);

    expect($service->isEligible(now()->subYears(7), $class->id))->toBeFalse()
        ->and($service->handle(now()->subYears(7)))->toHaveCount(0);
});

test('the recommended class matches the child age range', function () {
    $service = app(ResolveEligibleClasses::class);
    ClassRoom::factory()->create(['min_age' => 5, 'max_age' => 8]);
    $juniors = ClassRoom::factory()->create(['min_age' => 9, 'max_age' => 12]);

    expect($service->recommended(now()->subYears(10))?->id)->toBe($juniors->id)
        ->and($service->recommended(now()->subYears(7)))->not->toBeNull();
});
