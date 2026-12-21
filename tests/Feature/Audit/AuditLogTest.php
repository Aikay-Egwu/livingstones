<?php

use App\Actions\RecordAuditLog;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Fixtures\AuditFixture;

uses(RefreshDatabase::class);

test('creating an audited model writes a single audit entry', function () {
    $fixture = AuditFixture::create([
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
        'password' => 'super-secret',
    ]);

    $log = AuditLog::sole();

    expect($log->action)->toBe('created')
        ->and($log->subject_type)->toBe($fixture->getMorphClass())
        ->and($log->subject_id)->toBe($fixture->getKey());
});

test('sensitive attributes are redacted from the audit trail', function () {
    AuditFixture::create([
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
        'password' => 'super-secret',
    ]);

    // The raw password must never be persisted to the audit log.
    expect(AuditLog::sole()->changes['password'])->toBe('[redacted]');
});

test('updating an audited model logs only the changed attributes', function () {
    $fixture = AuditFixture::create([
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
        'password' => 'super-secret',
    ]);

    $fixture->update(['name' => 'Ada Byron']);

    $log = AuditLog::where('action', 'updated')->sole();

    expect($log->changes)->toHaveKey('name')
        ->and($log->changes['name'])->toBe('Ada Byron')
        ->and($log->changes)->not->toHaveKey('email');
});

test('deleting an audited model is recorded', function () {
    $fixture = AuditFixture::create([
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
        'password' => 'super-secret',
    ]);

    $fixture->delete();

    expect(AuditLog::where('action', 'deleted')->count())->toBe(1);
});

test('the audit action records the authenticated actor', function () {
    $actor = User::factory()->create();

    $this->actingAs($actor);
    app(RecordAuditLog::class)->handle('login', $actor);

    $log = AuditLog::where('action', 'login')->sole();

    expect($log->actor_id)->toBe($actor->id)
        ->and($log->actor_type)->toBe($actor->getMorphClass());
});
