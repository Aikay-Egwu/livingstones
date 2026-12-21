<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Child;
use App\Support\MembershipFees;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Member portal landing page summarising a family's account.
 */
class DashboardController extends Controller
{
    /**
     * Show the signed-in parent's family overview.
     */
    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('portal/dashboard', [
            'children' => $user->children()
                ->orderBy('first_name')
                ->get()
                ->map(fn (Child $child) => [
                    'id' => $child->id,
                    'first_name' => $child->first_name,
                    'last_name' => $child->last_name,
                    'age_group' => $child->age_group,
                    'date_of_birth' => $child->date_of_birth?->toDateString(),
                ]),
            'growthRecordCount' => $user->growthRecords()->count(),
            'membership' => MembershipFees::summary($user),
            'account' => [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'whatsapp' => $user->whatsapp,
                'location' => $user->location,
            ],
        ]);
    }
}
