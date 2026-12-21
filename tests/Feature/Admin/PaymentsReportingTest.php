<?php

use App\Models\AuditLog;
use App\Models\Child;
use App\Models\ChildPayment;
use App\Models\ClassRoom;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('parents and staff cannot view payment reporting', function () {
    expect(User::factory()->create()->can('manage-payments'))->toBeFalse()
        ->and(User::factory()->staff()->create()->can('manage-payments'))->toBeFalse()
        ->and(User::factory()->admin()->create()->can('manage-payments'))->toBeTrue();

    $this->actingAs(User::factory()->staff()->create())
        ->get(route('admin.payments.index'))
        ->assertForbidden();
});

test('an administrator sees aggregated settled payments', function () {
    $admin = User::factory()->admin()->create();
    $class = ClassRoom::factory()->create(['name' => 'Beginners']);
    $child = Child::factory()->create(['class_id' => $class->id]);

    ChildPayment::factory()->for($child)->create([
        'status' => 'succeeded',
        'amount' => 2000,
        'paid_at' => now(),
    ]);
    // A pending payment must not be counted.
    ChildPayment::factory()->for($child)->create([
        'status' => 'pending',
        'amount' => 5000,
        'paid_at' => null,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.payments.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/payments')
            ->where('summary.total', 2000)
            ->where('summary.count', 1)
            ->has('byMonth', 1)
            ->has('byClass', 1)
            ->has('byChild', 1)
        );
});

test('filters narrow the report by class', function () {
    $admin = User::factory()->admin()->create();
    $classA = ClassRoom::factory()->create();
    $classB = ClassRoom::factory()->create();

    ChildPayment::factory()->for(Child::factory()->create(['class_id' => $classA->id]))->create([
        'status' => 'succeeded',
        'amount' => 1000,
        'paid_at' => now(),
    ]);
    ChildPayment::factory()->for(Child::factory()->create(['class_id' => $classB->id]))->create([
        'status' => 'succeeded',
        'amount' => 3000,
        'paid_at' => now(),
    ]);

    $this->actingAs($admin)
        ->get(route('admin.payments.index', ['class_id' => $classA->id]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('summary.total', 1000)
            ->where('summary.count', 1)
        );
});

test('the csv export streams settled payments and is audited', function () {
    $admin = User::factory()->admin()->create();
    $child = Child::factory()->create(['first_name' => 'Ada', 'last_name' => 'Lovelace']);

    ChildPayment::factory()->for($child)->create([
        'status' => 'succeeded',
        'amount' => 2000,
        'paid_at' => now(),
    ]);

    $response = $this->actingAs($admin)->get(route('admin.payments.export'));

    $response->assertOk();
    expect($response->streamedContent())->toContain('Ada Lovelace');

    expect(AuditLog::where('action', 'payments.export')->exists())->toBeTrue();
});
