<?php

namespace App\Http\Controllers\Marketing;

use App\Http\Controllers\Controller;
use App\Http\Requests\Marketing\StoreMemberApplicationRequest;
use App\Models\MemberApplication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Public membership application submission.
 */
class MemberApplicationController extends Controller
{
    /**
     * Show the enrolment form.
     */
    public function create(): Response
    {
        return Inertia::render('marketing/apply');
    }

    /**
     * Store a new application and flag it for staff review.
     */
    public function store(StoreMemberApplicationRequest $request): RedirectResponse
    {
        $application = MemberApplication::create([
            ...$request->validated(),
            'status' => MemberApplication::STATUS_PENDING,
        ]);

        // Log the event without recording any personal data.
        Log::info('Member application submitted', [
            'application_id' => $application->id,
            'age_group' => $application->age_group,
            'commitment' => $application->commitment,
        ]);

        return back()->with('success', 'Application received. Our team will be in touch shortly.');
    }
}
