<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Logs out deactivated or suspended accounts on their next request, revoking
 * live sessions after an administrator moderates them. A suspension whose end
 * date has passed no longer blocks the account.
 */
class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        $reason = match (true) {
            $user instanceof User && $user->isDeactivated() => __('Your account has been deactivated.'),
            $user instanceof User && $user->isSuspended() => __('Your account is suspended until :date.', [
                'date' => $user->suspended_until?->toFormattedDateString() ?? '',
            ]),
            default => null,
        };

        if ($reason !== null) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => $reason]);
        }

        return $next($request);
    }
}
