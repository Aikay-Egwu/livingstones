<?php

use App\Enums\PaymentSource;
use App\Enums\PaymentStatus;
use App\Enums\SubmissionStatus;
use App\Models\Assessment;
use App\Models\AssessmentQuestion;
use App\Models\AssessmentSubmission;
use App\Models\AuditLog;
use App\Models\Child;
use App\Models\ChildPayment;
use App\Models\ClassRoom;
use App\Models\Habit;
use App\Models\HabitMark;
use App\Models\Teaching;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

afterEach(function (): void {
    CarbonImmutable::setTestNow();
});

/**
 * Move a child's registration date back to the given month for expiry checks.
 */
function backdateStudent(Child $child, string $date): Child
{
    $child->forceFill(['created_at' => CarbonImmutable::parse($date)])->saveQuietly();

    return $child;
}

test('only administrators can use the student payment screens', function () {
    $parent = User::factory()->create();
    $staff = User::factory()->staff()->create();
    $child = Child::factory()->for($parent)->create();

    $this->get(route('admin.students.index'))->assertRedirect(route('login'));

    $this->actingAs($parent)
        ->get(route('admin.students.index'))
        ->assertForbidden();

    $this->actingAs($staff)
        ->get(route('admin.students.show', $child))
        ->assertForbidden();

    $this->actingAs($staff)
        ->patch(route('admin.students.payment.update', $child), [
            'billing_month' => '2026-12',
            'status' => 'paid',
            'amount' => '20.00',
            'paid_at' => '2026-12-01',
        ])
        ->assertForbidden();
});

test('the student directory lists students and their selected-month payment state', function () {
    CarbonImmutable::setTestNow('2026-12-15 10:00:00');

    $admin = User::factory()->admin()->create();
    $class = ClassRoom::factory()->create(['name' => 'Seniors', 'fees' => '7.99']);
    $parent = User::factory()->create(['name' => 'Parent One']);

    $amara = backdateStudent(
        Child::factory()->for($parent)->create([
            'first_name' => 'Amara',
            'last_name' => 'Test',
            'class_id' => $class->id,
            'age_group' => '9-12',
        ]),
        '2026-09-10',
    );

    $zara = backdateStudent(
        Child::factory()->create([
            'first_name' => 'Zara',
            'last_name' => 'Sample',
            'class_id' => $class->id,
        ]),
        '2026-09-10',
    );

    ChildPayment::factory()->for($zara)->create([
        'billing_month' => '2026-12',
        'status' => PaymentStatus::Succeeded,
        'source' => PaymentSource::Manual,
        'amount' => 2500,
        'paid_at' => '2026-12-02',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.students.index', ['month' => '2026-12']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/students')
            ->where('filters.month', '2026-12')
            ->where('students.total', 2)
            ->where('students.data.0.id', $amara->id)
            ->where('students.data.0.payment.status', 'unpaid')
            ->where('students.data.0.payment.amount', '7.99')
            ->where('students.data.1.id', $zara->id)
            ->where('students.data.1.payment.status', 'paid')
        );

    $this->actingAs($admin)
        ->get(route('admin.students.index', [
            'search' => 'Amara',
            'class_id' => $class->id,
            'month' => '2026-11',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('students.total', 1)
            ->where('students.data.0.name', 'Amara Test')
            ->where('students.data.0.payment.status', 'expired')
        );
});

test('the student detail shows profile, assignments, habits, and payment history', function () {
    CarbonImmutable::setTestNow('2026-12-15 10:00:00');

    $admin = User::factory()->admin()->create();
    $parent = User::factory()->create([
        'name' => 'Parent One',
        'email' => 'parent.one@example.test',
    ]);
    $class = ClassRoom::factory()->create(['name' => 'Seniors', 'fees' => '7.99']);
    $child = backdateStudent(
        Child::factory()->for($parent)->create([
            'first_name' => 'Amara',
            'last_name' => 'Test',
            'class_id' => $class->id,
        ]),
        '2026-09-10',
    );

    $habits = Habit::factory()->count(2)->create();
    $class->habits()->attach($habits);

    $teaching = Teaching::factory()->create([
        'title' => 'Walking in Faith',
        'published_at' => now()->subWeek(),
    ]);
    $class->teachings()->attach($teaching);

    $assessment = Assessment::factory()->for($teaching)->published()->create([
        'title' => 'Faith in Action',
        'due_at' => now()->addDay(),
    ]);
    AssessmentQuestion::factory()->for($assessment)->create(['points' => 10]);

    AssessmentSubmission::factory()->for($assessment)->for($child)->create([
        'submitted_by_id' => $parent->id,
        'status' => SubmissionStatus::Graded,
        'score' => 8,
        'submitted_at' => '2026-12-14 09:00:00',
        'graded_by_id' => $admin->id,
        'graded_at' => '2026-12-14 10:00:00',
    ]);

    HabitMark::factory()->for($child)->for($habits->first())->create([
        'marked_by_id' => $parent->id,
        'date' => '2026-11-04',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.students.show', [
            'child' => $child,
            'month' => '2026-11',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/student-detail')
            ->where('student.name', 'Amara Test')
            ->where('student.parent.email', 'parent.one@example.test')
            ->where('month.value', '2026-11')
            ->where('payment.status', 'expired')
            ->where('payment.amount', '7.99')
            ->where('fee', '7.99')
            ->has('paymentHistory', 6)
            ->has('assignments', 1)
            ->where('assignments.0.title', 'Faith in Action')
            ->where('assignments.0.status', 'graded')
            ->where('assignments.0.score', 8)
            ->where('assignments.0.total_points', 10)
            ->where('tracker.month', '2026-11')
            ->has('tracker.habits', 2)
            ->where('tracker.total_marks', 1)
        );
});

test('large class fees are returned without thousands separators for manual payment inputs', function () {
    $admin = User::factory()->admin()->create();
    $class = ClassRoom::factory()->create(['fees' => '1000.50']);
    $child = Child::factory()->create(['class_id' => $class->id]);

    $this->actingAs($admin)->get(route('admin.students.show', $child))
        ->assertInertia(fn (Assert $page) => $page
            ->where('fee', '1000.50')
            ->where('payment.amount', '1000.50'));

    $this->actingAs($admin)->patch(route('admin.students.payment.update', $child), [
        'billing_month' => now()->format('Y-m'),
        'status' => 'paid',
        'amount' => '1000.50',
        'paid_at' => now()->toDateString(),
    ])->assertSessionHasNoErrors();

    expect($child->payments()->firstOrFail()->amount)->toBe(100050);
});

test('an administrator can record and update a manual monthly payment', function () {
    CarbonImmutable::setTestNow('2026-12-15 10:00:00');

    $admin = User::factory()->admin()->create();
    $parent = User::factory()->create();
    $child = backdateStudent(
        Child::factory()->for($parent)->create(),
        '2026-09-10',
    );

    $this->actingAs($admin)
        ->patch(route('admin.students.payment.update', $child), [
            'billing_month' => '2026-12',
            'status' => 'paid',
            'amount' => '25.50',
            'paid_at' => '2026-12-14',
            'note' => 'Bank transfer ref 123',
        ])
        ->assertRedirect();

    $payment = ChildPayment::query()
        ->where('child_id', $child->id)
        ->where('billing_month', '2026-12')
        ->firstOrFail();

    expect($payment->amount)->toBe(2550)
        ->and($payment->status)->toBe(PaymentStatus::Succeeded)
        ->and($payment->source)->toBe(PaymentSource::Manual)
        ->and($payment->recorded_by_id)->toBe($admin->id)
        ->and($payment->paid_at?->toDateString())->toBe('2026-12-14')
        ->and($payment->note)->toBe('Bank transfer ref 123')
        ->and(AuditLog::query()
            ->where('subject_type', $payment->getMorphClass())
            ->where('subject_id', $payment->id)
            ->where('action', 'created')
            ->exists())->toBeTrue();

    $this->actingAs($admin)
        ->patch(route('admin.students.payment.update', $child), [
            'billing_month' => '2026-12',
            'status' => 'failed',
            'amount' => '15.00',
            'note' => 'Cheque returned',
        ])
        ->assertRedirect();

    expect(ChildPayment::query()->where('child_id', $child->id)->count())->toBe(1);

    $payment->refresh();

    expect($payment->amount)->toBe(1500)
        ->and($payment->status)->toBe(PaymentStatus::Failed)
        ->and($payment->paid_at)->toBeNull()
        ->and($payment->note)->toBe('Cheque returned');
});

test('marking a manual monthly payment unpaid clears that month and audits it', function () {
    $admin = User::factory()->admin()->create();
    $parent = User::factory()->create();
    $child = Child::factory()->for($parent)->create();
    $payment = ChildPayment::factory()->for($child)->create([
        'billing_month' => '2026-12',
        'source' => PaymentSource::Manual,
        'recorded_by_id' => $admin->id,
    ]);

    $this->actingAs($admin)
        ->patch(route('admin.students.payment.update', $child), [
            'billing_month' => '2026-12',
            'status' => 'unpaid',
            'note' => 'Recorded against the wrong month',
        ])
        ->assertRedirect();

    expect(ChildPayment::find($payment->id))->toBeNull()
        ->and(AuditLog::query()
            ->where('subject_type', $payment->getMorphClass())
            ->where('subject_id', $payment->id)
            ->where('action', 'deleted')
            ->exists())->toBeTrue();
});

test('a stripe-owned monthly record cannot be overwritten manually', function () {
    $admin = User::factory()->admin()->create();
    $parent = User::factory()->create();
    $child = Child::factory()->for($parent)->create();
    $payment = ChildPayment::factory()->for($child)->create([
        'billing_month' => '2026-12',
        'source' => PaymentSource::Stripe,
        'status' => PaymentStatus::Failed,
        'paid_at' => null,
    ]);

    $this->actingAs($admin)
        ->patch(route('admin.students.payment.update', $child), [
            'billing_month' => '2026-12',
            'status' => 'paid',
            'amount' => '20.00',
            'paid_at' => '2026-12-01',
        ])
        ->assertSessionHasErrors('status');

    expect($payment->fresh()->status)->toBe(PaymentStatus::Failed);
});

test('manual monthly payment updates require valid fields', function () {
    $admin = User::factory()->admin()->create();
    $child = Child::factory()->create();

    $this->actingAs($admin)
        ->patch(route('admin.students.payment.update', $child), [
            'billing_month' => '2026-13',
            'status' => 'paid',
        ])
        ->assertSessionHasErrors(['billing_month', 'amount', 'paid_at']);

    $this->actingAs($admin)
        ->patch(route('admin.students.payment.update', $child), [
            'billing_month' => '2026-12',
            'status' => 'settled',
            'amount' => '20.00',
            'paid_at' => '2026-12-01',
        ])
        ->assertSessionHasErrors('status');

    expect(ChildPayment::query()->count())->toBe(0);
});
