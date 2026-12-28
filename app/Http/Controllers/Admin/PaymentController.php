<?php

namespace App\Http\Controllers\Admin;

use App\Actions\RecordAuditLog;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\ChildPayment;
use App\Models\ClassRoom;
use App\Models\Setting;
use App\Support\MembershipFees;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Administrator-only financial reporting over the mirrored child payments.
 */
class PaymentController extends Controller
{
    /**
     * Show totals broken down by month, class, and child, with optional filters.
     */
    public function index(Request $request): Response
    {
        $filters = $this->filters($request);
        $report = $this->buildReport($filters);

        return Inertia::render('admin/payments', [
            'filters' => $filters,
            'fee' => MembershipFees::money(MembershipFees::perChildCents()),
            'currency' => strtoupper((string) config('services.stripe.currency', 'gbp')),
            'classes' => ClassRoom::query()
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn (ClassRoom $class) => ['id' => $class->id, 'name' => $class->name]),
            'summary' => $report['summary'],
            'byMonth' => $report['byMonth'],
            'byClass' => $report['byClass'],
            'byChild' => $report['byChild'],
        ]);
    }

    /**
     * Update the fallback monthly fee for children without an assigned class.
     */
    public function updateFee(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'fee' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:100000'],
        ]);

        // Store the fee in minor units so it matches payment amounts.
        Setting::put(
            Setting::MEMBERSHIP_CHILD_FEE,
            (string) (int) round(((float) $validated['fee']) * 100),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Membership fee updated.')]);

        return back();
    }

    /**
     * Stream the filtered payments as a CSV download and record who exported it.
     */
    public function export(Request $request, RecordAuditLog $audit): StreamedResponse
    {
        $filters = $this->filters($request);
        $payments = $this->query($filters)->with(['child'])->latest('paid_at')->get();

        $audit->handle('payments.export', null, ['filters' => $filters]);

        return response()->streamDownload(function () use ($payments): void {
            $out = fopen('php://output', 'w');

            if ($out === false) {
                return;
            }

            fputcsv($out, ['Date', 'Child', 'Type', 'Amount', 'Currency', 'Status', 'Receipt']);

            foreach ($payments as $payment) {
                fputcsv($out, [
                    $payment->paid_at?->toDateString() ?? $payment->created_at?->toDateString(),
                    $payment->child?->fullName(),
                    $payment->type->value,
                    $payment->formattedAmount(),
                    strtoupper($payment->currency),
                    $payment->status->value,
                    $payment->receipt_url,
                ]);
            }

            fclose($out);
        }, 'payments-'.now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv']);
    }

    /**
     * Normalise the report filters from the request.
     *
     * @return array{from: string|null, to: string|null, class_id: int|null}
     */
    private function filters(Request $request): array
    {
        return [
            'from' => $request->date('from')?->toDateString(),
            'to' => $request->date('to')?->toDateString(),
            'class_id' => $request->integer('class_id') ?: null,
        ];
    }

    /**
     * Base query for settled payments matching the filters.
     *
     * @param  array{from: string|null, to: string|null, class_id: int|null}  $filters
     * @return Builder<ChildPayment>
     */
    private function query(array $filters): Builder
    {
        return ChildPayment::query()
            ->where('status', PaymentStatus::Succeeded->value)
            ->when($filters['from'], fn (Builder $query, string $from) => $query->whereDate('paid_at', '>=', $from))
            ->when($filters['to'], fn (Builder $query, string $to) => $query->whereDate('paid_at', '<=', $to))
            ->when($filters['class_id'], fn (Builder $query, int $classId) => $query->whereHas(
                'child',
                fn (Builder $child) => $child->where('class_id', $classId),
            ));
    }

    /**
     * Build the aggregated report. Grouping happens in PHP so the report stays
     * database-agnostic.
     *
     * @param  array{from: string|null, to: string|null, class_id: int|null}  $filters
     * @return array{summary: array<string, mixed>, byMonth: array<int, array<string, mixed>>, byClass: array<int, array<string, mixed>>, byChild: array<int, array<string, mixed>>}
     */
    private function buildReport(array $filters): array
    {
        $rows = $this->query($filters)
            ->with(['child.classRoom'])
            ->get()
            ->map(function (ChildPayment $payment): array {
                // Pull the class name out first so a missing class falls back cleanly.
                $className = $payment->child?->classRoom?->name;

                return [
                    'child_id' => $payment->child_id,
                    'child' => $payment->child?->fullName() ?? __('Unknown'),
                    'class' => $className ?? __('Unassigned'),
                    'month' => $payment->paid_at?->format('Y-m') ?? 'unknown',
                    'amount' => (int) $payment->amount,
                    'currency' => strtoupper($payment->currency),
                ];
            });

        $first = $rows->first();

        return [
            'summary' => [
                'total' => (int) $rows->sum('amount'),
                'count' => $rows->count(),
                'currency' => is_array($first)
                    ? (string) $first['currency']
                    : strtoupper((string) config('services.stripe.currency', 'gbp')),
            ],
            'byMonth' => $rows->groupBy('month')
                ->map(fn (Collection $group, string $month): array => [
                    'month' => $month,
                    'total' => (int) $group->sum('amount'),
                    'count' => $group->count(),
                ])
                ->sortByDesc('month')
                ->values()
                ->all(),
            'byClass' => $rows->groupBy('class')
                ->map(fn (Collection $group, string $class): array => [
                    'class' => $class,
                    'total' => (int) $group->sum('amount'),
                    'count' => $group->count(),
                ])
                ->sortByDesc('total')
                ->values()
                ->all(),
            'byChild' => $rows->groupBy('child_id')
                ->map(fn (Collection $group): array => [
                    'child' => (string) (($group->first() ?? [])['child'] ?? __('Unknown')),
                    'total' => (int) $group->sum('amount'),
                    'count' => $group->count(),
                ])
                ->sortByDesc('total')
                ->values()
                ->all(),
        ];
    }
}
