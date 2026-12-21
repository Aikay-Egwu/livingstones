<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Username/password sign-in for students using the dedicated "child" guard.
 */
class LoginController extends Controller
{
    /**
     * Show the student sign-in screen.
     */
    public function create(): Response
    {
        return Inertia::render('student/login');
    }

    /**
     * Authenticate a student with the credentials their parent created.
     */
    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::guard('child')->attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'username' => __('These credentials do not match our records.'),
            ]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('student.dashboard'));
    }

    /**
     * Sign the current student out.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('child')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('student.login');
    }
}
