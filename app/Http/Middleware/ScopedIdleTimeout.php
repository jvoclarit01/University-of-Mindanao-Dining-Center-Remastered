<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Per-role idle timeout per UMDC-ISP-2026-02 §4.10.e:
 *   - POSOTS cashier terminals: 15 minutes
 *   - All other authenticated roles:    30 minutes  (matches SESSION_LIFETIME)
 *
 * Laravel's SESSION_LIFETIME alone cannot give us a role-scoped cap
 * because it is global. This middleware tracks the user's own last
 * activity timestamp in the session (key `umdc.last_activity`) and
 * tears the session down when the role-appropriate threshold is hit.
 *
 * Note: SESSION_LIFETIME=30 is set in .env.example; this middleware
 * tightens the cashier seat below that. If you ever bump
 * SESSION_LIFETIME above 30, revisit the cap for non-cashier roles.
 */
class ScopedIdleTimeout
{
    private const SESSION_KEY = 'umdc.last_activity';

    /** @var array<string, int> minutes */
    private const ROLE_CAP_MINUTES = [
        'cashier' => 15,
    ];

    private const DEFAULT_CAP_MINUTES = 30;

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            return $next($request);
        }

        $cap  = self::ROLE_CAP_MINUTES[$user->role] ?? self::DEFAULT_CAP_MINUTES;
        $last = $request->session()->get(self::SESSION_KEY);

        if ($last !== null) {
            $lastSeen = Carbon::createFromTimestamp((int) $last);
            if ($lastSeen->diffInMinutes(Carbon::now()) >= $cap) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()
                    ->route('login')
                    ->withErrors(['email' => 'Session expired due to inactivity. Please sign in again.']);
            }
        }

        $request->session()->put(self::SESSION_KEY, Carbon::now()->timestamp);
        return $next($request);
    }
}
