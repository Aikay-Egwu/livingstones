<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MemberApplication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Review and process public membership applications.
 */
class ApplicationController extends Controller
{
    /**
     * Paginated list of every application, newest first.
     */
    public function index(Request $request): Response
    {
        $status = trim($request->string('status')->value());

        $applications = MemberApplication::query()
            ->when($status, fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString()
            ->through(fn (MemberApplication $application) => [
                'id' => $application->id,
                'child_full_name' => $application->child_full_name,
                'age_group' => $application->age_group,
                'location' => $application->location,
                'submitted_by_name' => $application->submitted_by_name,
                'submitter_relationship' => $application->submitter_relationship,
                'email' => $application->email,
                'parent_whatsapp' => $application->parent_whatsapp,
                'child_whatsapp' => $application->child_whatsapp,
                'commitment' => $application->commitment,
                'notes' => $application->notes,
                'status' => $application->status,
                'created_at' => $application->created_at->toDateString(),
            ]);

        return Inertia::render('admin/applications', [
            'applications' => $applications,
            'filters' => ['status' => $status],
        ]);
    }

    /**
     * Move an application through the review workflow.
     */
    public function update(Request $request, MemberApplication $application): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in([
                MemberApplication::STATUS_PENDING,
                MemberApplication::STATUS_APPROVED,
                MemberApplication::STATUS_REJECTED,
            ])],
        ]);

        $application->update($validated);

        Log::info('Member application status changed', [
            'application_id' => $application->id,
            'status' => $validated['status'],
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Application updated.')]);

        return back();
    }
}
