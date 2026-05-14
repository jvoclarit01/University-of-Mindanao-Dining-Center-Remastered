<?php
namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthorizationController extends Controller
{
    /**
     * Per UMDC-ISP-2026-02 §4.10.f: lockout after 5 consecutive failed
     * attempts for at least 15 minutes (or until an admin clears it).
     */
    private const MAX_FAILED_ATTEMPTS = 5;
    private const LOCKOUT_MINUTES     = 15;

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required'],
        ]);

        $user = User::where('email', $credentials['email'])->first();

        // Generic failure message — never disclose which of (no-such-user,
        // wrong-password, deactivated, locked-out) actually applied.
        $generic = ['email' => 'Invalid email or password.'];

        if (! $user || ! $user->is_active) {
            return back()->withErrors($generic)->withInput($request->only('email'));
        }

        if ($user->isLockedOut()) {
            return back()->withErrors($generic)->withInput($request->only('email'));
        }

        if (! Hash::check($credentials['password'], $user->password)) {
            $this->registerFailedAttempt($user);
            return back()->withErrors($generic)->withInput($request->only('email'));
        }

        // Successful login: clear the counter, then issue the session.
        $user->forceFill([
            'failed_login_attempts' => 0,
            'locked_until'          => null,
        ])->save();

        Auth::login($user);
        $request->session()->regenerate();

        return match ($user->role) {
            'cashier'           => redirect()->route('pos'),
            'kitchen_manager'   => redirect()->route('kp'),
            'inventory_manager' => redirect()->route('im'),
            default             => redirect()->route('reports.dashboard'),
        };
    }

    private function registerFailedAttempt(User $user): void
    {
        $attempts = $user->failed_login_attempts + 1;

        $update = ['failed_login_attempts' => $attempts];
        if ($attempts >= self::MAX_FAILED_ATTEMPTS) {
            $update['locked_until']          = Carbon::now()->addMinutes(self::LOCKOUT_MINUTES);
            $update['failed_login_attempts'] = 0; // reset counter once lock starts
        }
        $user->forceFill($update)->save();
    }
}
