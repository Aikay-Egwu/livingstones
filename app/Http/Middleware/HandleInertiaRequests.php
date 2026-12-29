<?php

namespace App\Http\Middleware;

use App\Models\Child;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $student = $request->user('child');

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'childDateBounds' => Child::dateOfBirthBounds(),
            'auth' => [
                'user' => $user,
                // Students sign in through the separate "child" guard.
                'child' => $student instanceof Child ? [
                    'id' => $student->id,
                    'name' => $student->fullName(),
                ] : null,
            ],
            // Authorization flags so the UI can hide controls the user cannot use.
            'can' => [
                'manageContent' => $user instanceof User && $user->can('manage-content'),
                'manageClasses' => $user instanceof User && $user->can('manage-classes'),
                'manageAccounts' => $user instanceof User && $user->can('manage-accounts'),
                'manageAdmins' => $user instanceof User && $user->can('manage-admins'),
                'managePayments' => $user instanceof User && $user->can('manage-payments'),
            ],
            // Flash messages surfaced after form submissions and redirects.
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
