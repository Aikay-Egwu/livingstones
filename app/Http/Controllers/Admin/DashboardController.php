<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Child;
use App\Models\Event;
use App\Models\MemberApplication;
use App\Models\NewsletterSubscriber;
use App\Models\Teaching;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Overview screen for the administration console.
 */
class DashboardController extends Controller
{
    /**
     * Show headline counts and the most recent applications.
     */
    public function __invoke(): Response
    {
        return Inertia::render('admin/dashboard', [
            'stats' => [
                'members' => User::query()->where('role', Role::Parent->value)->count(),
                'children' => Child::query()->count(),
                'pendingApplications' => MemberApplication::query()->pending()->count(),
                'subscribers' => NewsletterSubscriber::query()->confirmed()->count(),
                'teachings' => Teaching::query()->count(),
                'events' => Event::query()->count(),
            ],
            'recentApplications' => MemberApplication::query()
                ->with('user')
                ->latest()
                ->limit(5)
                ->get()
                ->map(fn (MemberApplication $application) => [
                    'id' => $application->id,
                    'name' => $application->user?->name,
                    'email' => $application->email ?? $application->user?->email,
                    'status' => $application->status,
                    'created_at' => $application->created_at->toDateString(),
                ]),
        ]);
    }
}
