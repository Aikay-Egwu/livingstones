<?php

use App\Models\AuditLog;
use App\Models\ModerationAction;
use App\Models\User;
use App\Notifications\AccountStatusChangedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('a parent cannot moderate an account', function () {
    $parent = User::factory()->create();
    $target = User::factory()->create();

    $this->actingAs($parent)
        ->post(route('admin.members.suspend', $target), ['reason' => 'x', 'duration_days' => 7])
        ->assertForbidden();

    expect($target->fresh()->isSuspended())->toBeFalse();
});

test('staff cannot moderate an account', function () {
    $staff = User::factory()->staff()->create();
    $target = User::factory()->create();

    $this->actingAs($staff)
        ->post(route('admin.members.close', $target), ['reason' => 'x'])
        ->assertForbidden();
});

test('an administrator can suspend a member with a reason and duration', function () {
    Notification::fake();

    $admin = User::factory()->admin()->create();
    $target = User::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.members.suspend', $target), [
            'reason' => 'Repeated absences',
            'duration_days' => 14,
        ])
        ->assertRedirect();

    expect($target->fresh()->isSuspended())->toBeTrue();

    $this->assertDatabaseHas('moderation_actions', [
        'user_id' => $target->id,
        'action' => 'suspend',
        'reason' => 'Repeated absences',
        'actor_id' => $admin->id,
    ]);

    Notification::assertSentTo($target, AccountStatusChangedNotification::class);

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'account.suspend',
        'subject_id' => $target->id,
    ]);
});

test('suspending requires a reason and duration', function () {
    $admin = User::factory()->admin()->create();
    $target = User::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.members.suspend', $target), [])
        ->assertSessionHasErrors(['reason', 'duration_days']);

    expect($target->fresh()->isSuspended())->toBeFalse();
});

test('a suspended member is logged out and blocked', function () {
    $member = User::factory()->create(['suspended_until' => now()->addWeek()]);

    $this->actingAs($member)
        ->get(route('dashboard'))
        ->assertRedirect(route('login'));

    expect(auth()->check())->toBeFalse();
});

test('an expired suspension no longer blocks the member', function () {
    $member = User::factory()->create(['suspended_until' => now()->subDay()]);

    expect($member->isSuspended())->toBeFalse();

    $this->actingAs($member)->get(route('dashboard'))->assertOk();
});

test('an administrator can close an account', function () {
    Notification::fake();

    $admin = User::factory()->admin()->create();
    $target = User::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.members.close', $target), ['reason' => 'Policy breach'])
        ->assertRedirect();

    expect($target->fresh()->isDeactivated())->toBeTrue();

    $this->assertDatabaseHas('moderation_actions', [
        'user_id' => $target->id,
        'action' => 'close',
    ]);
});

test('a closed account cannot sign in', function () {
    $admin = User::factory()->admin()->create();
    $target = User::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.members.close', $target), ['reason' => 'x']);

    $this->actingAs($target->fresh())
        ->get(route('dashboard'))
        ->assertRedirect(route('login'));
});

test('an administrator can reinstate a suspended member', function () {
    Notification::fake();

    $admin = User::factory()->admin()->create();
    $target = User::factory()->create(['suspended_until' => now()->addWeek()]);

    $this->actingAs($admin)
        ->post(route('admin.members.reinstate', $target))
        ->assertRedirect();

    expect($target->fresh()->isSuspended())->toBeFalse();

    $this->assertDatabaseHas('moderation_actions', [
        'user_id' => $target->id,
        'action' => 'reinstate',
    ]);

    Notification::assertSentTo($target, AccountStatusChangedNotification::class);
});

test('an administrator cannot moderate their own account', function () {
    $admin = User::factory()->admin()->create();
    User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.members.suspend', $admin), ['reason' => 'x', 'duration_days' => 7])
        ->assertSessionHasErrors('member');

    expect($admin->fresh()->isSuspended())->toBeFalse();
});

test('an administrator cannot moderate another administrator', function () {
    $admin = User::factory()->admin()->create();
    $otherAdmin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.members.close', $otherAdmin), ['reason' => 'x'])
        ->assertSessionHasErrors('member');

    expect($otherAdmin->fresh()->isDeactivated())->toBeFalse();
});

test('the member detail page exposes moderation state and history', function () {
    $admin = User::factory()->admin()->create();
    $member = User::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.members.suspend', $member), ['reason' => 'Note', 'duration_days' => 5]);

    $this->actingAs($admin)
        ->get(route('admin.members.show', $member))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/member-detail')
            ->where('member.is_suspended', true)
            ->where('member.can_moderate', true)
            ->has('moderationHistory', 1)
            ->where('moderationHistory.0.action', 'suspend'));
});

test('a staff viewer cannot see moderation controls', function () {
    $staff = User::factory()->staff()->create();
    $member = User::factory()->create();

    $this->actingAs($staff)
        ->get(route('admin.members.show', $member))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('member.can_moderate', false));
});

test('moderation records are written to the database', function () {
    $admin = User::factory()->admin()->create();
    $member = User::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.members.suspend', $member), ['reason' => 'Test', 'duration_days' => 3]);

    expect(ModerationAction::query()->where('user_id', $member->id)->count())->toBe(1)
        ->and(AuditLog::query()->where('action', 'account.suspend')->exists())->toBeTrue();
});
