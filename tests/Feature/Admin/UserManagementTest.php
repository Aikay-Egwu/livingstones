<?php

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\User;
use App\Notifications\AccountRemovedNotification;
use App\Notifications\RoleChangedNotification;
use App\Notifications\StaffAccountCreatedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

test('an administrator can invite a staff member with a password-set email', function () {
    Notification::fake();

    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.users.store'), [
            'name' => 'New Staff',
            'email' => 'staff@example.com',
            'role' => 'staff',
        ])
        ->assertRedirect();

    $staff = User::where('email', 'staff@example.com')->firstOrFail();

    // Provisioned accounts are verified (the invite proves email ownership)
    // and linked back to the inviting administrator.
    expect($staff->role)->toBe(Role::Staff)
        ->and($staff->invited_by_id)->toBe($admin->id)
        ->and($staff->invited_at)->not->toBeNull()
        ->and($staff->email_verified_at)->not->toBeNull();

    Notification::assertSentTo($staff, StaffAccountCreatedNotification::class);
});

test('an administrator can invite another administrator', function () {
    Notification::fake();

    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('admin.users.store'), [
        'name' => 'Second Admin',
        'email' => 'admin2@example.com',
        'role' => 'admin',
    ])->assertRedirect();

    expect(User::where('email', 'admin2@example.com')->firstOrFail()->role)->toBe(Role::Admin);
});

test('inviting a duplicate email fails validation', function () {
    $admin = User::factory()->admin()->create();
    User::factory()->create(['email' => 'taken@example.com']);

    $this->actingAs($admin)
        ->post(route('admin.users.store'), [
            'name' => 'Someone',
            'email' => 'taken@example.com',
            'role' => 'staff',
        ])
        ->assertSessionHasErrors('email');
});

test('staff and parents cannot access team management', function () {
    $staff = User::factory()->staff()->create();
    $parent = User::factory()->create();

    $this->actingAs($staff)->get(route('admin.users.index'))->assertForbidden();
    $this->actingAs($parent)->get(route('admin.users.index'))->assertForbidden();

    $this->actingAs($staff)->post(route('admin.users.store'), [
        'name' => 'X',
        'email' => 'x@example.com',
        'role' => 'staff',
    ])->assertForbidden();
});

test('an administrator can change a role, notify the member, and it is audited', function () {
    Notification::fake();

    $admin = User::factory()->admin()->create();
    $staff = User::factory()->staff()->create();

    $this->actingAs($admin)
        ->patch(route('admin.users.update', $staff), ['role' => 'admin'])
        ->assertRedirect();

    expect($staff->fresh()->role)->toBe(Role::Admin);
    Notification::assertSentTo($staff, RoleChangedNotification::class);

    $log = AuditLog::where('subject_id', $staff->id)
        ->where('action', 'updated')
        ->latest('id')
        ->first();

    expect($log)->not->toBeNull()
        ->and($log->actor_id)->toBe($admin->id);
});

test('the last administrator cannot be demoted', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->patch(route('admin.users.update', $admin), ['role' => 'staff'])
        ->assertSessionHasErrors('role');

    expect($admin->fresh()->role)->toBe(Role::Admin);
});

test('an administrator cannot remove their own account', function () {
    $admin = User::factory()->admin()->create();
    User::factory()->admin()->create();

    $this->actingAs($admin)
        ->delete(route('admin.users.destroy', $admin))
        ->assertSessionHasErrors('member');

    expect($admin->fresh()->isDeactivated())->toBeFalse();
});

test('an administrator can remove a staff member who is deactivated and notified', function () {
    Notification::fake();

    $admin = User::factory()->admin()->create();
    $staff = User::factory()->staff()->create();

    $this->actingAs($admin)
        ->delete(route('admin.users.destroy', $staff))
        ->assertRedirect();

    expect($staff->fresh()->isDeactivated())->toBeTrue();
    Notification::assertSentTo($staff, AccountRemovedNotification::class);
});

test('a parent account cannot be managed through the team console', function () {
    $admin = User::factory()->admin()->create();
    $parent = User::factory()->create();

    $this->actingAs($admin)
        ->patch(route('admin.users.update', $parent), ['role' => 'admin'])
        ->assertNotFound();

    $this->actingAs($admin)
        ->delete(route('admin.users.destroy', $parent))
        ->assertNotFound();

    expect($parent->fresh()->role)->toBe(Role::Parent);
});

test('the team index lists only active staff and administrators', function () {
    $admin = User::factory()->admin()->create();
    User::factory()->staff()->create();
    User::factory()->staff()->create(['deactivated_at' => now()]);
    User::factory()->create();

    $this->actingAs($admin)
        ->get(route('admin.users.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/users')
            ->has('teams.data', 2));
});

test('the team index can be filtered by role', function () {
    $admin = User::factory()->admin()->create();
    User::factory()->staff()->create();

    $this->actingAs($admin)
        ->get(route('admin.users.index', ['role' => 'staff']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/users')
            ->has('teams.data', 1));
});
