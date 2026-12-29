<?php

use App\Models\Child;
use App\Models\ClassRoom;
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
    'age 3' => [3, '3-4'],
    'age 4' => [4, '3-4'],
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

test('a parent sees the WhatsApp link for their child’s assigned class', function () {
    $parent = User::factory()->create();
    $class = ClassRoom::factory()->create(['whatsapp_group' => 'https://chat.whatsapp.com/assigned-group']);
    $otherClass = ClassRoom::factory()->create(['whatsapp_group' => 'https://chat.whatsapp.com/other-group']);
    $child = Child::factory()->for($parent)->create(['first_name' => 'A linked', 'class_id' => $class->id]);
    $withoutLink = Child::factory()->for($parent)->create(['first_name' => 'B no link', 'class_id' => ClassRoom::factory()->create()->id]);
    $unassigned = Child::factory()->for($parent)->create(['first_name' => 'C unassigned', 'class_id' => null]);
    $otherChild = Child::factory()->create(['class_id' => $otherClass->id]);

    $this->actingAs($parent)->get(route('portal.children.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('children.0.class_whatsapp_group', $class->whatsapp_group)
            ->where('children.1.class_whatsapp_group', null)
            ->where('children.2.class_whatsapp_group', null)
        );

    $this->actingAs($parent)->get(route('portal.children.show', $child))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('portal/child')
            ->where('child.class_name', $class->name)
            ->where('child.class_whatsapp_group', $class->whatsapp_group)
        );

    foreach ([$withoutLink, $unassigned] as $childWithoutLink) {
        $this->actingAs($parent)->get(route('portal.children.show', $childWithoutLink))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('child.class_whatsapp_group', null));
    }

    $this->actingAs($parent)->get(route('portal.children.show', $otherChild))->assertForbidden();
});

test('child registration excludes the whole year three years back and later', function () {
    $this->travelTo(now()->setDate(2026, 6, 15));
    $parent = User::factory()->create();
    $data = ['first_name' => 'Amara', 'last_name' => 'Okafor'];

    foreach (['2023-01-01', '2023-12-31', '2024-01-01', '2026-01-01', '2027-01-01', '2009-06-15', 'not-a-date'] as $date) {
        $this->actingAs($parent)->post(route('portal.children.store'), [...$data, 'date_of_birth' => $date])
            ->assertSessionHasErrors('date_of_birth');
    }

    foreach (['2022-12-31', '2009-06-16'] as $date) {
        $this->actingAs($parent)->post(route('portal.children.store'), [...$data, 'date_of_birth' => $date])
            ->assertSessionHasNoErrors();
    }

    $this->actingAs($parent)->get(route('portal.children.index'))
        ->assertInertia(fn ($page) => $page
            ->where('childDateBounds.min', '2009-06-16')
            ->where('childDateBounds.max', '2022-12-31')
        );

    $child = $parent->children()->firstOrFail();
    $this->actingAs($parent)->patch(route('portal.children.update', $child), [...$data, 'date_of_birth' => '2023-01-01'])
        ->assertSessionHasErrors('date_of_birth');

    $this->travelBack();
});
