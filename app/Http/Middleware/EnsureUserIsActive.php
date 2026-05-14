<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Force re-authentication for any user whose is_active flag was
 * flipped to false after their session was created.
 *
 * Ref: UMDC-ISP-2026-02 §4.10.d.2 (live-session enforcement)
 *      UMDC-AUDIT-2026-02 F-08 / RISK-002
 */
class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->withErrors([
                    'email' => 'Your account is no longer active. Please contact an administrator.',
                ]);
        }

        return $next($request);
    }
}
