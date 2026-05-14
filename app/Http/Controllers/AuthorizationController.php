<?php
namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthorizationController extends Controller
{
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required'],
        ]);

        $user = User::where('email', $credentials['email'])->first();

        // Generic failure message — never disclose which of (no-such-user,
        // wrong-password, deactivated) actually applied. Ref: UMDC-ISP §4.10.d.
        if (! $user
            || ! $user->is_active
            || ! Hash::check($credentials['password'], $user->password)) {
            return back()
                ->withErrors(['email' => 'Invalid email or password.'])
                ->withInput($request->only('email'));
        }

        Auth::login($user);
        $request->session()->regenerate();

        return match ($user->role) {
            'cashier'           => redirect()->route('pos'),
            'kitchen_manager'   => redirect()->route('kp'),
            'inventory_manager' => redirect()->route('im'),
            default             => redirect()->route('reports.dashboard'),
        };
    }
}
