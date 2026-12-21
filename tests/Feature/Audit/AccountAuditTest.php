<?php

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Laravel\Fortify\Features;

uses(RefreshDatabase::class);

test('registering an account writes an audit entry', function () {
    $this->skipUnlessFortifyHas(Features::registration());

    $this->post(route('register.store'), [
        'name' => 'New Parent',
        'email' => 'new@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $user = User::where('email', 'new@example.com')->firstOrFail();

    expect(AuditLog::where('action', 'created')
        ->where('subject_type', $user->getMorphClass())
        ->where('subject_id', $user->id)
        ->exists())->toBeTrue();
});

test('updating a profile writes an audit entry', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->patch(route('profile.update'), [
        'name' => 'Renamed Parent',
        'email' => $user->email,
    ]);

    $log = AuditLog::where('action', 'updated')
        ->where('subject_id', $user->id)
        ->latest('id')
        ->firstOrFail();

    expect($log->actor_id)->toBe($user->id)
        ->and($log->changes)->toHaveKey('name');
});

test('verifying an email writes an audit entry', function () {
    $user = User::factory()->unverified()->create();

    $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
        'id' => $user->id,
        'hash' => sha1($user->email),
    ]);

    $this->actingAs($user)->get($url);

    $log = AuditLog::where('subject_id', $user->id)
        ->where('action', 'updated')
        ->latest('id')
        ->first();

    expect($log)->not->toBeNull()
        ->and($log->changes)->toHaveKey('email_verified_at');
});

test('signing in and out are audited', function () {
    $user = User::factory()->create();

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    expect(AuditLog::where('action', 'auth.login')->where('actor_id', $user->id)->exists())
        ->toBeTrue();

    $this->post(route('logout'));

    expect(AuditLog::where('action', 'auth.logout')->where('actor_id', $user->id)->exists())
        ->toBeTrue();
});

test('deleting an account is audited with the acting user', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->delete(route('profile.destroy'), [
        'password' => 'password',
        'confirm_data_retention' => true,
    ]);

    $log = AuditLog::where('action', 'deleted')
        ->where('subject_id', $user->id)
        ->latest('id')
        ->first();

    expect($log)->not->toBeNull()
        ->and($log->actor_id)->toBe($user->id);
});
