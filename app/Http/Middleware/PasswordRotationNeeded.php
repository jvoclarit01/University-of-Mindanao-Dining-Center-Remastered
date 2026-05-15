<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Forces re-authentication with a new password once the 90-day
 * rotation window has expired (UMDC-ISP-2026-02 §4.10.f).
 *
 * Only applies to interactive browser sessions (not API/export
 * routes). The user is allowed to reach the password change form
 * and submit it, but nothing else until they comply.
 */
class PasswordRotationNeeded
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            return $next($request);
        }

        // Skip the password change routes themselves to avoid a redirect loop.
        if ($request->routeIs('password.edit', 'password.update')) {
            return $next($request);
        }

        if ($user->passwordRotationDue()) {
            return redirect()
                ->route('password.edit')
                ->withErrors([
                    'password' => 'Your password has expired. Please set a new one (90-day rotation policy).',
                ]);
        }

        return $next($request);
    }
}