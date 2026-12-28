<?php

namespace App\Http\Controllers\Marketing;

use App\Actions\RecordClassAssignment;
use App\Http\Controllers\Controller;
use App\Http\Requests\Marketing\StoreEnrolmentChildRequest;
use App\Http\Requests\Marketing\StoreMemberApplicationRequest;
use App\Models\Child;
use App\Models\MemberApplication;
use App\Models\User;
use App\Notifications\ChildAddedNotification;
use App\Notifications\MemberWelcomeNotification;
use App\Support\MembershipFees;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Public multi-step membership enrolment: register the parent, email a
 * verification link, then register one or more children.
 */
class MemberApplicationController extends Controller
{
    /**
     * Step 1: show the parent details form.
     */
    public function create(): Response
    {
        return Inertia::render('marketing/apply');
    }

    /**
     * Step 1 submit: create the parent account, start their application, email
     * a verification link, and sign them in so they can add children.
     */
    public function store(StoreMemberApplicationRequest $request): RedirectResponse
    {
        $data = $request->validated();

        // Create the account and its application together so a failure leaves nothing behind.
        $parent = DB::transaction(function () use ($data): User {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'gender' => $data['gender'],
                'phone' => $data['phone'],
            ]);

            MemberApplication::create([
                'user_id' => $user->id,
                'email' => $data['email'],
                'gender' => $data['gender'],
                'status' => MemberApplication::STATUS_PENDING,
            ]);

            return $user;
        });

        Auth::login($parent);

        // Send the signed link the parent clicks to verify their address.
        $parent->sendEmailVerificationNotification();

        // Welcome the new member as soon as their account exists.
        $parent->notify(new MemberWelcomeNotification);

        Log::info('Membership enrolment started', ['user_id' => $parent->id]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Account created. Check your email to verify your address.'),
        ]);

        return redirect()->route('apply.children');
    }

    /**
     * Step 2: show the add-child form with the children added so far.
     */
    public function children(Request $request): Response
    {
        return Inertia::render('marketing/apply-children', [
            'verified' => $request->user()->hasVerifiedEmail(),
            'email' => $request->user()->email,
            'children' => $request->user()->children()
                ->orderBy('first_name')
                ->get()
                ->map(fn (Child $child) => [
                    'id' => $child->id,
                    'first_name' => $child->first_name,
                    'last_name' => $child->last_name,
                    'age_group' => $child->age_group,
                    'date_of_birth' => $child->date_of_birth?->toDateString(),
                ]),
        ]);
    }

    /**
     * Step 2 submit: register a child, then finish or keep adding more.
     */
    public function storeChild(StoreEnrolmentChildRequest $request, RecordClassAssignment $assignment): RedirectResponse
    {
        $data = $request->validated();

        $child = $request->user()->children()->create([
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'date_of_birth' => $data['date_of_birth'],
            'whatsapp' => $data['whatsapp'] ?? null,
            'notes' => $data['notes'] ?? null,
        ]);

        $assignment->handle($child, assignWhenMissing: true);

        $request->user()->notify(new ChildAddedNotification(
            childName: $child->fullName(),
            className: $child->classRoom?->name,
            monthlyFee: $child->classRoom?->fees,
        ));

        // "Add another" keeps the parent on this step; otherwise wrap up.
        if ($data['action'] === 'save_and_add') {
            Inertia::flash('toast', [
                'type' => 'success',
                'message' => __('Child added. Add another or continue.'),
            ]);

            return back();
        }

        return redirect()->route('apply.complete');
    }

    /**
     * Step 3: confirmation page with verification status and the membership fee.
     */
    public function complete(Request $request): Response
    {
        return Inertia::render('marketing/apply-complete', [
            'verified' => $request->user()->hasVerifiedEmail(),
            'email' => $request->user()->email,
            'summary' => MembershipFees::summary($request->user()),
        ]);
    }
}
