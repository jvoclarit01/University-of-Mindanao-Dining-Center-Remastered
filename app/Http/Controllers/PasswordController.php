<?php

namespace App\Http\Controllers;

use App\Models\PasswordHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

/**
 * Authenticated self-service password change for UMDC personnel
 * (UMDC-ISP-2026-02 §4.10.f). There is intentionally no anonymous
 * forgot-password flow: POS terminals are shared kiosks where an
 * unauthenticated reset would create more risk than it removes.
 */
class PasswordController extends Controller
{
    private const HISTORY_KEEP = 5;

    public function edit()
    {
        return view('password-change');
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'current_password'      => ['required', 'current_password'],
            'password'              => [
                'required',
                'confirmed',
                Password::min(12)->mixedCase()->numbers()->symbols()->uncompromised(),
            ],
        ]);

        $user        = $request->user();
        $newPassword = $data['password'];

        // Block reuse of last N passwords (§4.10.f).
        foreach ($user->passwordHistories()->latest()->take(self::HISTORY_KEEP)->get() as $past) {
            if (Hash::check($newPassword, $past->password_hash)) {
                return back()->withErrors([
                    'password' => 'New password must be different from your last '
                        . self::HISTORY_KEEP . ' passwords.',
                ]);
            }
        }
        // ...and against the current one specifically (covers the case where
        // history is empty, e.g. seeded admin).
        if (Hash::check($newPassword, $user->password)) {
            return back()->withErrors([
                'password' => 'New password must be different from your current password.',
            ]);
        }

        // Record the OLD hash in history before swapping it out.
        PasswordHistory::create([
            'user_id'       => $user->id,
            'password_hash' => $user->password,
        ]);

        // Trim history to the last N entries.
        $stale = $user->passwordHistories()
            ->orderByDesc('created_at')
            ->skip(self::HISTORY_KEEP)
            ->take(PHP_INT_MAX)
            ->pluck('id');
        if ($stale->isNotEmpty()) {
            PasswordHistory::whereIn('id', $stale)->delete();
        }

        $user->forceFill([
            'password'             => Hash::make($newPassword),
            'password_changed_at'  => now(),
        ])->save();

        // Rotate the session id so any stolen pre-rotation cookie is voided.
        $request->session()->regenerate();

        return redirect()->route('password.edit')->with('status', 'Password updated successfully.');
    }
}
