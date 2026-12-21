<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('manage-content is granted to staff and administrators only', function () {
    expect(User::factory()->create()->can('manage-content'))->toBeFalse()
        ->and(User::factory()->staff()->create()->can('manage-content'))->toBeTrue()
        ->and(User::factory()->admin()->create()->can('manage-content'))->toBeTrue();
});

test('manage-classes is granted to staff and administrators only', function () {
    expect(User::factory()->create()->can('manage-classes'))->toBeFalse()
        ->and(User::factory()->staff()->create()->can('manage-classes'))->toBeTrue()
        ->and(User::factory()->admin()->create()->can('manage-classes'))->toBeTrue();
});

test('account and admin management are administrator-only', function () {
    expect(User::factory()->create()->can('manage-accounts'))->toBeFalse()
        ->and(User::factory()->staff()->create()->can('manage-accounts'))->toBeFalse()
        ->and(User::factory()->admin()->create()->can('manage-accounts'))->toBeTrue()
        ->and(User::factory()->create()->can('manage-admins'))->toBeFalse()
        ->and(User::factory()->staff()->create()->can('manage-admins'))->toBeFalse()
        ->and(User::factory()->admin()->create()->can('manage-admins'))->toBeTrue();
});

test('manage-payments is granted to administrators only', function () {
    expect(User::factory()->create()->can('manage-payments'))->toBeFalse()
        ->and(User::factory()->staff()->create()->can('manage-payments'))->toBeFalse()
        ->and(User::factory()->admin()->create()->can('manage-payments'))->toBeTrue();
});

test('authorization flags are shared with the frontend', function () {
    $parent = User::factory()->create();
    $admin = User::factory()->admin()->create();

    $this->actingAs($parent)
        ->get(route('portal.dashboard'))
        ->assertInertia(fn ($page) => $page
            ->where('can.manageContent', false)
            ->where('can.manageAdmins', false)
            ->where('can.managePayments', false)
        );

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertInertia(fn ($page) => $page
            ->where('can.manageContent', true)
            ->where('can.manageAdmins', true)
            ->where('can.managePayments', true)
        );
});
