<?php

namespace App\Http\Controllers\Admin;

use App\Actions\BuildHabitTracker;
use App\Actions\RecordStudentMonthlyPayment;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateStudentPaymentRequest;
use App\Models\Assessment;
use App\Models\AssessmentSubmission;
use App\Models\Child;
use App\Models\ClassRoom;
use App\Models\PaymentReminder;
use App\Models\User;
use App\Support\MembershipFees;
use App\Support\StudentPayments;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Administrator view of students, their work, habits, and monthly payments.
 */
class StudentController extends Controller
{
    /**
     * Searchable student directory with the selected month's payment state.
     */
    public function index(Request $request): Response
    {
        $month = StudentPayments::resolveMonth($request->string('month')->value());
        $search = trim($request->string('search')->value());
        $classId = $request->integer('class_id') ?: null;

        $students = Child::query()
            ->with([
                'user:id,name,email',
                'classRoom:id,name,fees',
                'payments' => fn ($query) => $query
                    ->where('billing_month', $month->format('Y-m'))
                    ->with('recordedBy:id,name'),
            ])
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search): void {
                $query->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($user) => $user
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%"));
            }))
            ->when($classId, fn ($query) => $query->where('class_id', $classId))
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Child $child): array => [
                'id' => $child->id,
                'name' => $child->fullName(),
                'age_group' => $child->age_group,
                'class_name' => $child->classRoom?->name,
                'parent' => $child->user?->name,
                'parent_email' => $child->user?->email,
                'payment' => StudentPayments::present($child, $month, $child->payments->first()),
            ]);

        return Inertia::render('admin/students', [
            'students' => $students,
            'filters' => [
                'search' => $search,
                'class_id' => $classId,
                'month' => $month->format('Y-m'),
            ],
            'monthLabel' => $month->format('F Y'),
            'classes' => ClassRoom::query()
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn (ClassRoom $class): array => [
                    'id' => $class->id,
                    'name' => $class->name,
                ]),
        ]);
    }

    /**
     * One student's profile, assignments, selected-month habits, and payments.
     */
    public function show(
        Request $request,
        Child $child,
        BuildHabitTracker $trackerBuilder,
    ): Response {
        $month = StudentPayments::resolveMonth($request->string('month')->value());
        $monthKey = $month->format('Y-m');

        $child->load([
            'user:id,name,email,phone,whatsapp',
            'classRoom:id,name,fees',
            'payments' => fn ($query) => $query
                ->where('billing_month', $monthKey)
                ->with('recordedBy:id,name'),
            'paymentReminders' => fn ($query) => $query->where('billing_month', $monthKey),
        ]);

        $payment = $child->payments->first();
        $reminder = $child->paymentReminders->first();

        /** @var array<int, CarbonImmutable> $historyMonths */
        $historyMonths = [];
        $cursor = $month->subMonthsNoOverflow(5)->startOfMonth();

        for ($index = 0; $index < 6; $index++) {
            $historyMonths[] = $cursor;
            $cursor = $cursor->addMonthNoOverflow();
        }

        $historyKeys = array_map(
            fn (CarbonImmutable $historyMonth): string => $historyMonth->format('Y-m'),
            $historyMonths,
        );
        $historyPayments = $child->payments()
            ->whereIn('billing_month', $historyKeys)
            ->with('recordedBy:id,name')
            ->get()
            ->keyBy('billing_month');
        $historyReminders = PaymentReminder::query()
            ->where('child_id', $child->id)
            ->whereIn('billing_month', $historyKeys)
            ->get()
            ->keyBy('billing_month');

        $paymentHistory = array_map(
            fn (CarbonImmutable $historyMonth): array => StudentPayments::present(
                $child,
                $historyMonth,
                $historyPayments->get($historyMonth->format('Y-m')),
                $historyReminders->get($historyMonth->format('Y-m')),
            ),
            $historyMonths,
        );

        return Inertia::render('admin/student-detail', [
            'student' => [
                'id' => $child->id,
                'name' => $child->fullName(),
                'first_name' => $child->first_name,
                'last_name' => $child->last_name,
                'date_of_birth' => $child->date_of_birth?->toDateString(),
                'age_group' => $child->age_group,
                'class_name' => $child->classRoom?->name,
                'username' => $child->username,
                'has_login' => $child->hasLogin(),
                'whatsapp' => $child->whatsapp,
                'notes' => $child->notes,
                'parent' => $child->user === null ? null : [
                    'id' => $child->user->id,
                    'name' => $child->user->name,
                    'email' => $child->user->email,
                    'phone' => $child->user->phone,
                    'whatsapp' => $child->user->whatsapp,
                ],
                'joined_at' => $child->created_at?->toDateString(),
            ],
            'month' => [
                'value' => $monthKey,
                'label' => $month->format('F Y'),
                'prev_month' => $month->subMonthNoOverflow()->format('Y-m'),
                'next_month' => $month->addMonthNoOverflow()->format('Y-m'),
            ],
            'payment' => StudentPayments::present($child, $month, $payment, $reminder),
            'paymentHistory' => array_reverse($paymentHistory),
            'fee' => MembershipFees::money(MembershipFees::forChild($child)),
            'currency' => strtoupper((string) config('services.stripe.currency', 'gbp')),
            'today' => CarbonImmutable::now()->toDateString(),
            'assignments' => $this->assignments($child),
            'tracker' => ['child_name' => $child->fullName()] + $trackerBuilder->handle($child, $month),
        ]);
    }

    /**
     * Record, change, or clear the manual payment for one month.
     */
    public function updatePayment(
        UpdateStudentPaymentRequest $request,
        Child $child,
        RecordStudentMonthlyPayment $record,
    ): RedirectResponse {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);

        /** @var array{billing_month: string, status: string, amount?: string|int|float|null, paid_at?: string|null, note?: string|null} $validated */
        $validated = $request->validated();
        $record->handle($child, $validated, $actor);

        $monthLabel = StudentPayments::parseMonth($validated['billing_month'])->format('F Y');

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => match ($validated['status']) {
                'paid' => __('Payment for :month marked as paid.', ['month' => $monthLabel]),
                'pending' => __('Payment for :month marked as pending.', ['month' => $monthLabel]),
                'failed' => __('Payment for :month marked as failed.', ['month' => $monthLabel]),
                'unpaid' => __('Payment for :month marked as unpaid.', ['month' => $monthLabel]),
                default => __('Payment for :month updated.', ['month' => $monthLabel]),
            },
        ]);

        return back();
    }

    /**
     * Published assessments for the student's class with completion state.
     *
     * @return array<int, array<string, mixed>>
     */
    private function assignments(Child $child): array
    {
        if ($child->class_id === null) {
            return [];
        }

        $teachingIds = $child->teachings()->published()->pluck('teachings.id');

        if ($teachingIds->isEmpty()) {
            return [];
        }

        $submissions = AssessmentSubmission::query()
            ->where('child_id', $child->id)
            ->get()
            ->keyBy('assessment_id');

        return Assessment::query()
            ->whereIn('teaching_id', $teachingIds)
            ->where('is_published', true)
            ->with(['teaching:id,title', 'questions:id,assessment_id,points'])
            ->orderBy('due_at')
            ->orderBy('title')
            ->get()
            ->map(function (Assessment $assessment) use ($submissions): array {
                $submission = $submissions->get($assessment->id);
                $overdue = $submission === null && $assessment->due_at?->isPast() === true;
                $status = $submission?->status->value ?? ($overdue ? 'overdue' : 'pending');

                return [
                    'id' => $assessment->id,
                    'title' => $assessment->title,
                    'teaching_title' => $assessment->teaching?->title,
                    'due_at' => $assessment->due_at?->toDateString(),
                    'status' => $status,
                    'status_label' => $submission?->status->label() ?? ($overdue ? __('Overdue') : __('Pending')),
                    'submitted_at' => $submission?->submitted_at?->toDateString(),
                    'score' => $submission?->score,
                    'total_points' => (int) $assessment->questions->sum('points'),
                ];
            })
            ->all();
    }
}
