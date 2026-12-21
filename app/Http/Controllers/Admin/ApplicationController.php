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
            ->with('user')
            ->withCount('children')
            ->when($status, fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString()
            ->through(fn (MemberApplication $application) => [
                'id' => $application->id,
                'name' => $application->user?->name,
                'email' => $application->email ?? $application->user?->email,
                'gender' => $application->gender ?? $application->user?->gender,
                'phone' => $application->user?->phone,
                'children_count' => $application->children_count,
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
