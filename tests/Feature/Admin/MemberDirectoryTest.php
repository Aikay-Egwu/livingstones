<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('staff can filter the member directory by role', function () {
    $parent = User::factory()->create();
    $staff = User::factory()->staff()->create();
    $admin = User::factory()->admin()->create();

    foreach (['parent' => $parent, 'staff' => $staff, 'admin' => $admin] as $role => $member) {
        $this->actingAs($staff)
            ->get(route('admin.members.index', ['role' => $role]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/members')
                ->where('filters.role', $role)
                ->where('members.total', 1)
                ->where('members.data.0.id', $member->id)
                ->where('members.data.0.role', $role)
            );
    }
});

test('role and search filters can be combined', function () {
    $viewer = User::factory()->admin()->create();
    $matchingParent = User::factory()->create(['name' => 'Amara Parent']);
    User::factory()->staff()->create(['name' => 'Amara Staff']);
    User::factory()->create(['name' => 'Zara Parent']);

    $this->actingAs($viewer)
        ->get(route('admin.members.index', [
            'search' => 'Amara',
            'role' => 'parent',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.search', 'Amara')
            ->where('filters.role', 'parent')
            ->where('members.total', 1)
            ->where('members.data.0.id', $matchingParent->id)
        );
});

test('an unknown role filter is ignored', function () {
    $viewer = User::factory()->admin()->create();

    $this->actingAs($viewer)
        ->get(route('admin.members.index', ['role' => 'owner']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.role', null)
            ->where('members.total', 1)
        );
});
